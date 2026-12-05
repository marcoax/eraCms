<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Country;
use App\Models\News;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The inline editor of the admin list writes one field at a time through
 * `admin.api.list_field`. It validates that field against the rules the
 * model's field spec declares, so a duplicate no longer reaches the database.
 */
class AdminListInlineFieldValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->getAdminOptionSetUp();
        $admin = AdminUser::factory()->create(['locale' => 'it']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }

    #[Test]
    public function it_rejects_a_duplicate_value(): void
    {
        $this->actingAsCountryOperator();
        Country::factory()->create(['iso_code' => 'IT']);
        $country = Country::factory()->create(['iso_code' => 'FR']);

        $this->patchJson($this->updateUrl($country), $this->payload('iso_code', 'IT'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');

        $this->assertSame('FR', $country->fresh()->iso_code);
    }

    #[Test]
    public function it_accepts_a_free_value(): void
    {
        $this->actingAsCountryOperator();
        $country = Country::factory()->create(['iso_code' => 'FR']);

        $this->patchJson($this->updateUrl($country), $this->payload('iso_code', 'ES'))
            ->assertSuccessful();

        $this->assertSame('ES', $country->fresh()->iso_code);
    }

    #[Test]
    public function it_returns_422_for_a_nonnumeric_news_sort(): void
    {
        $news = News::factory()->create(['sort' => 4]);

        $this->patchJson(route('admin.api.list_field', ['section' => 'news', 'id' => $news->id]), [
            'field' => 'sort', 'value' => 'abc',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('value')
            ->assertJsonPath('errors.value.0', trans('validation.integer', ['attribute' => trans('admin.label.sort')]));

        $this->assertSame(4, $news->fresh()->sort);
    }

    #[Test]
    #[DataProvider('invalidSortValues')]
    public function it_returns_422_for_an_invalid_news_sort(string $value): void
    {
        $news = News::factory()->create(['sort' => 4]);

        $this->patchJson(route('admin.api.list_field', ['section' => 'news', 'id' => $news->id]), [
            'field' => 'sort', 'value' => $value,
        ])->assertUnprocessable()->assertJsonValidationErrors('value');

        $this->assertSame(4, $news->fresh()->sort);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSortValues(): array
    {
        return ['negative' => ['-1'], 'decimal' => ['1.25']];
    }

    #[Test]
    public function it_accepts_a_numeric_news_sort(): void
    {
        $news = News::factory()->create(['sort' => 4]);

        $this->patchJson(route('admin.api.list_field', ['section' => 'news', 'id' => $news->id]), [
            'field' => 'sort', 'value' => '7',
        ])->assertSuccessful();

        $this->assertSame(7, $news->fresh()->sort);
    }

    /**
     * A secondary-locale key (`title_en`) has no field spec entry of its own: it is
     * validated against its base attribute's rules.
     */
    #[Test]
    #[DataProvider('invalidSecondaryLocaleTitles')]
    public function it_validates_a_secondary_locale_value_against_its_base_field(string $value): void
    {
        $news = $this->translatedNews();

        $this->patchJson(route('admin.api.list_field', ['section' => 'news', 'id' => $news->id]), [
            'field' => 'title_en', 'value' => $value,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('value');

        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'en', 'title' => 'English title']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSecondaryLocaleTitles(): array
    {
        return ['empty' => [''], 'too long' => [str_repeat('a', 256)]];
    }

    #[Test]
    public function it_accepts_a_valid_secondary_locale_value(): void
    {
        $news = $this->translatedNews();

        $this->patchJson(route('admin.api.list_field', ['section' => 'news', 'id' => $news->id]), [
            'field' => 'title_en', 'value' => 'New English title',
        ])->assertSuccessful();

        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'en', 'title' => 'New English title']);
        $this->assertDatabaseHas('news_translations', ['news_id' => $news->id, 'locale' => 'it', 'title' => 'Titolo italiano']);
    }

    #[Test]
    public function it_lets_a_record_keep_its_own_value(): void
    {
        $this->actingAsCountryOperator();
        $country = Country::factory()->create(['iso_code' => 'FR', 'name' => 'France']);

        $this->patchJson($this->updateUrl($country), $this->payload('iso_code', 'FR'))
            ->assertSuccessful();

        $this->assertSame('FR', $country->fresh()->iso_code);
    }

    /**
     * A column whose field spec declares no rules keeps writing straight through.
     */
    #[Test]
    public function it_leaves_an_unvalidated_field_alone(): void
    {
        $this->actingAsCountryOperator();
        $country = Country::factory()->create(['name' => 'France']);

        $this->patchJson($this->updateUrl($country), $this->payload('name', 'Francia'))
            ->assertSuccessful();

        $this->assertSame('Francia', $country->fresh()->name);
    }

    #[Test]
    public function it_no_longer_writes_through_a_get_request(): void
    {
        $country = Country::factory()->create(['iso_code' => 'FR']);

        $this->getJson($this->updateUrl($country).'?'.http_build_query($this->payload('iso_code', 'ES')))
            ->assertRedirect();

        $this->assertSame('FR', $country->fresh()->iso_code);
    }

    #[Test]
    public function a_guest_cannot_update_an_inline_field(): void
    {
        $this->actingAsGuest('admin');
        $country = Country::factory()->create(['iso_code' => 'FR']);

        $this->patchJson($this->updateUrl($country), $this->payload('iso_code', 'ES'))
            ->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertSame('FR', $country->fresh()->iso_code);
    }

    private function translatedNews(): News
    {
        return News::factory()->create([
            'en' => ['title' => 'English title', 'created_by' => 1, 'update_by' => 1],
            'it' => ['title' => 'Titolo italiano', 'created_by' => 1, 'update_by' => 1],
        ]);
    }

    private function actingAsCountryOperator(): void
    {
        $operator = AdminUser::factory()->create(['locale' => 'it']);
        $operator->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 100]));
        $this->actingAs($operator, 'admin');
    }

    private function updateUrl(Country $country): string
    {
        return route('admin.api.list_field', ['section' => 'countries', 'id' => $country->id]);
    }

    /**
     * @return array{field: string, value: string}
     */
    private function payload(string $field, string $value): array
    {
        return ['field' => $field, 'value' => $value];
    }
}
