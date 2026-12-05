<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminApiSuggestTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // The locale is explicit: `setlocaleadmin` reads it from the admin user, and
        // it decides which translation a translated caption resolves to.
        $this->adminUser = AdminUser::factory()->create([
            'first_name' => 'Operator',
            'last_name' => 'Operator',
            'locale' => 'en',
        ]);
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
    }

    #[Test]
    public function it_suggests_the_records_matching_the_term(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', ['caption' => 'first_name']);
        $wanted = AdminUser::factory()->create(['first_name' => 'Alice', 'last_name' => 'Rossi']);
        AdminUser::factory()->create(['first_name' => 'Bruno', 'last_name' => 'Verdi']);

        $response = $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => 'Ali']);

        $response->assertOk()->assertExactJson([['id' => $wanted->id, 'value' => 'Alice']]);
    }

    #[Test]
    public function it_matches_every_search_field_inside_the_configured_filter(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', [
            'caption' => 'first_name',
            'searchFields' => ['first_name', 'last_name'],
            'filter' => ['is_active' => 1],
        ]);
        $byFirstName = AdminUser::factory()->create([
            'first_name' => 'Zeta', 'last_name' => 'Rossi', 'is_active' => 1,
        ]);
        $byLastName = AdminUser::factory()->create([
            'first_name' => 'Carlo', 'last_name' => 'Zeta', 'is_active' => 1,
        ]);
        AdminUser::factory()->create([
            'first_name' => 'Zeta', 'last_name' => 'Neri', 'is_active' => 0,
        ]);
        AdminUser::factory()->create([
            'first_name' => 'Neri', 'last_name' => 'Zeta', 'is_active' => 0,
        ]);

        $response = $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => 'Zeta']);

        $response->assertOk();
        $this->assertEqualsCanonicalizing([
            ['id' => $byFirstName->id, 'value' => 'Zeta'],
            ['id' => $byLastName->id, 'value' => 'Carlo'],
        ], $response->json());
    }

    #[Test]
    public function it_matches_a_translated_caption(): void
    {
        $this->configureSuggestField('articles', 'article_id', ['caption' => 'title']);
        $wanted = Article::factory()->create(['title' => 'Milano centrale']);
        Article::factory()->create(['title' => 'Torino porta nuova']);

        $response = $this->suggest(['section' => 'articles', 'field' => 'article_id', 'q' => 'Milano']);

        $response->assertOk()->assertExactJson([['id' => $wanted->id, 'value' => 'Milano centrale']]);
    }

    #[Test]
    public function it_offers_only_the_records_a_parent_only_filter_selects(): void
    {
        $this->configureSuggestField('articles', 'article_id', [
            'caption' => 'title',
            'filter' => ['parent_id' => 0],
        ]);
        $top = Article::factory()->create(['title' => 'Milano centrale', 'parent_id' => 0]);
        Article::factory()->create(['title' => 'Milano porta genova', 'parent_id' => $top->id]);

        $response = $this->suggest(['section' => 'articles', 'field' => 'article_id', 'q' => 'Milano']);

        $response->assertOk()->assertExactJson([['id' => $top->id, 'value' => 'Milano centrale']]);
    }

    #[Test]
    public function it_ignores_a_model_a_caption_and_a_filter_sent_by_the_client(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', ['caption' => 'first_name']);
        $wanted = AdminUser::factory()->create(['first_name' => 'Alice']);

        $response = $this->suggest([
            'section' => 'adminusers',
            'field' => 'admin_user_id',
            'q' => 'Ali',
            'model' => 'article',
            'value' => 'email',
            'caption' => 'email',
            'where' => '1 = 0',
            'filter' => ['id' => 0],
        ]);

        $response->assertOk()->assertExactJson([['id' => $wanted->id, 'value' => 'Alice']]);
    }

    #[Test]
    public function it_treats_a_wildcard_in_the_term_as_a_literal_character(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', ['caption' => 'first_name']);
        AdminUser::factory()->create(['first_name' => 'Alice']);

        $response = $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => '%']);

        $response->assertOk()->assertExactJson([]);
    }

    #[Test]
    public function it_caps_the_number_of_suggestions(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', ['caption' => 'first_name']);
        AdminUser::factory()->count(30)->create(['first_name' => 'Capped']);

        $response = $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => 'Capped']);

        $response->assertOk();
        $this->assertCount(25, $response->json());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unknownFieldProvider(): array
    {
        return [
            'unknown field' => ['unknown_id'],
            'SQL injection' => ['id) union select 1 --'],
        ];
    }

    #[Test]
    #[DataProvider('unknownFieldProvider')]
    public function it_returns_a_validation_error_for_an_unknown_field_without_querying_it(string $field): void
    {
        $statements = [];
        DB::listen(function ($query) use (&$statements): void {
            $statements[] = $query->sql;
        });

        $this->suggest(['section' => 'adminusers', 'field' => $field, 'q' => 'a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('field');

        $this->assertSame([], array_values(array_filter($statements, fn (string $sql): bool => str_contains(strtolower($sql), 'admin_users') && str_contains(strtolower($sql), ' like ')
        )), 'Invalid suggest fields must not execute a target search query.');
    }

    #[Test]
    public function it_rejects_a_searchable_field_that_is_not_a_suggest_field(): void
    {
        Config::set('eraCms.admin.list.section.adminusers.field_searchable.email', [
            'type' => 'text',
            'field' => 'email',
        ]);

        $this->suggest(['section' => 'adminusers', 'field' => 'email', 'q' => 'a'])
            ->assertNotFound();
    }

    #[Test]
    public function it_rejects_a_field_closed_to_the_admin_user(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', [
            'caption' => 'first_name',
            'roles' => ['su'],
        ]);

        $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => 'a'])
            ->assertNotFound();
    }

    #[Test]
    public function it_rejects_a_caption_the_model_hides(): void
    {
        $this->configureSuggestField('adminusers', 'admin_user_id', ['caption' => 'password']);

        $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => 'a'])
            ->assertNotFound();
    }

    #[Test]
    public function it_turns_away_a_section_closed_to_the_admin_user(): void
    {
        Config::set('eraCms.admin.list.section.adminusers.roles', ['su']);
        $this->configureSuggestField('adminusers', 'admin_user_id', ['caption' => 'first_name']);

        $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id', 'q' => 'a'])
            ->assertRedirect(admin_resolve_path())
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    #[Test]
    public function it_turns_away_an_unknown_section(): void
    {
        $this->suggest(['section' => 'nonexistent', 'field' => 'admin_user_id', 'q' => 'a'])
            ->assertRedirect(admin_resolve_path())
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    #[Test]
    public function it_requires_the_field_and_the_term(): void
    {
        $this->suggest(['section' => 'adminusers', 'q' => 'a'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('field');

        $this->suggest(['section' => 'adminusers', 'field' => 'admin_user_id'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function configureSuggestField(string $section, string $field, array $config): void
    {
        Config::set(
            "eraCms.admin.list.section.{$section}.field_searchable.{$field}",
            ['label' => $field, 'type' => 'suggest', 'value' => 'id'] + $config
        );
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function suggest(array $query): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')
            ->getJson(route('admin.api.suggest', $query));
    }
}
