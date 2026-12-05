<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Block;
use App\Models\Country;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The list's bulk delete and the page's block list delete a record through
 * `admin.api.delete`, with the rule of the row delete.
 */
class AdminAjaxDeleteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith([null])]
    #[TestWith(['invalid'])]
    public function delete_rejects_a_missing_or_invalid_csrf_token(?string $token): void
    {
        $this->signInAs('user');
        $article = Article::factory()->create(['title' => 'Original']);
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'delete-token'])
            ->deleteJson($this->deleteUrl('articles', $article->id), ['_token' => $token])
            ->assertStatus(419);

        $this->assertModelExists($article);
        $this->assertSame('Original', $article->fresh()->title);
    }

    #[Test]
    public function delete_accepts_a_valid_csrf_token(): void
    {
        $this->signInAs('user');
        $article = Article::factory()->create();
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'delete-token'])
            ->deleteJson($this->deleteUrl('articles', $article->id), ['_token' => 'delete-token'])
            ->assertOk();

        $this->assertModelMissing($article);
    }

    #[Test]
    public function it_deletes_a_record_of_the_section(): void
    {
        $this->signInAs('user');
        $article = Article::factory()->create();

        $this->deleteJson($this->deleteUrl('articles', $article->id))
            ->assertOk()
            ->assertJson(['status' => 'OK']);

        $this->assertModelMissing($article);
    }

    #[Test]
    public function the_page_deletes_a_block_through_the_blocks_section(): void
    {
        $this->signInAs('user');
        $block = Block::factory()->create();

        $this->deleteJson($this->deleteUrl('blocks', $block->id))->assertOk();

        $this->assertModelMissing($block);
    }

    #[Test]
    public function a_user_cannot_delete_an_admin_user(): void
    {
        $this->signInAs('user');
        $target = AdminUser::factory()->create();

        $this->deleteJson($this->deleteUrl('adminusers', $target->id))->assertForbidden();

        $this->assertModelExists($target);
    }

    #[Test]
    public function a_section_with_delete_disabled_refuses_even_the_super_user(): void
    {
        $this->signInAs('su');
        $country = Country::factory()->create();

        $this->deleteJson($this->deleteUrl('countries', $country->id))->assertForbidden();

        $this->assertModelExists($country);
    }

    #[Test]
    public function the_list_of_a_section_with_delete_disabled_offers_no_selection(): void
    {
        $this->signInAs('su');
        Country::factory()->create();

        $this->getJson(route('admin_list_data', ['section' => 'countries']))->assertOk()->assertJsonPath('data.selectable', false);
        $this->getJson(route('admin_list_data', ['section' => 'articles']))->assertOk()->assertJsonPath('data.selectable', true);
    }

    #[Test]
    public function an_unknown_section_or_record_is_not_found(): void
    {
        $this->signInAs('su');

        $this->deleteJson($this->deleteUrl(Str::random(8), 1))->assertNotFound();
        $this->deleteJson($this->deleteUrl('articles', 999999))->assertNotFound();
    }

    #[Test]
    public function a_guest_cannot_delete(): void
    {
        $article = Article::factory()->create();

        $this->deleteJson($this->deleteUrl('articles', $article->id))
            ->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertModelExists($article);
    }

    #[Test]
    public function the_model_keyed_path_is_gone(): void
    {
        $this->signInAs('su');
        $article = Article::factory()->create();

        $this->deleteJson(url("admin-era/api/delete/Article/{$article->id}"))->assertNotFound();

        $this->assertModelExists($article);
    }

    private function signInAs(string $role): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => $role, 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }

    private function deleteUrl(string $section, int $id): string
    {
        return route('admin.api.delete', ['section' => $section, 'id' => $id]);
    }
}
