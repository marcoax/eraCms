<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\News;
use App\Models\Role;
use App\Models\Social;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminModelDuplicateTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestWith(['admin_destroy', ''])]
    #[TestWith(['admin_duplicate', 'POST'])]
    #[TestWith(['admin.crud.duplicate', 'POST'])]
    public function legacy_get_requests_return_405_without_writing(string $route, string $method): void
    {
        $news = News::factory()->create();
        $before = $news->fresh()->getAttributes();

        $this->actingAs($this->superUser(), 'admin')
            ->getJson(route($route, ['section' => 'news', 'model' => 'News', 'id' => $news->id]))
            ->assertStatus(405)->assertHeader('Allow', $method);

        $this->assertDatabaseCount('news', 1);
        $this->assertSame($before, $news->fresh()->getAttributes());
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['invalid'])]
    public function page_copy_rejects_a_missing_or_invalid_csrf_token(?string $token): void
    {
        $news = News::factory()->create();
        $this->actingAs($this->superUser(), 'admin');
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'copy-token'])
            ->postJson(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]), ['_token' => $token])
            ->assertStatus(419);

        $this->assertDatabaseCount('news', 1);
        $this->assertModelExists($news);
    }

    #[Test]
    public function page_copy_accepts_a_valid_csrf_token_and_returns_the_filtered_section_destination(): void
    {
        config()->set('eraCms.admin.list.section.private_news', [
            ...config('eraCms.admin.list.section.news'),
            'actions' => ['copy' => 1],
            'list_query_string_parameters' => ['title'],
        ]);
        $news = News::factory()->create();
        $this->actingAs($this->superUser(), 'admin');
        $this->app['env'] = 'production';

        $response = $this->withSession(['_token' => 'copy-token'])
            ->postJson(route('admin_duplicate', ['section' => 'private_news', 'id' => $news->id, 'title' => 'Oak', 'unlisted' => 'discard']), ['_token' => 'copy-token']);

        $clone = News::query()->whereKeyNot($news->id)->sole();
        $response->assertOk()->assertJsonPath('data.redirect', route('admin_edit', ['section' => 'private_news', 'id' => $clone->id, 'title' => 'Oak']));
        $this->assertModelExists($news);
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['invalid'])]
    public function modal_copy_rejects_a_missing_or_invalid_csrf_token(?string $token): void
    {
        config()->set('eraCms.admin.list.section.socials.actions.copy-modal', 1);
        $social = Social::factory()->create(['title' => 'Original']);
        $this->actingAs($this->superUser(), 'admin');
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'copy-token'])
            ->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => $social->id]), ['_token' => $token])
            ->assertStatus(419);

        $this->assertDatabaseCount('socials', 1);
        $this->assertSame('Original', $social->fresh()->title);
    }

    #[Test]
    public function modal_copy_accepts_a_valid_csrf_token(): void
    {
        config()->set('eraCms.admin.list.section.socials.actions.copy-modal', 1);
        $social = Social::factory()->create(['title' => 'Original']);
        $this->actingAs($this->superUser(), 'admin');
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 'copy-token'])
            ->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => $social->id]), ['_token' => 'copy-token'])
            ->assertOk()->assertJsonPath('data.title', 'Original')->assertJsonPath('data.id', null);

        $this->assertDatabaseCount('socials', 1);
    }

    #[Test]
    public function a_missing_section_or_record_cannot_be_duplicated_on_either_surface(): void
    {
        config()->set('eraCms.admin.list.section.socials.actions.copy-modal', 1);
        $this->actingAs($this->superUser(), 'admin');

        $this->post(route('admin_duplicate', ['section' => 'news', 'id' => 999999]))->assertNotFound();
        $this->post(route('admin_duplicate', ['section' => 'unknown_section', 'id' => 1]))->assertRedirect(admin_resolve_path());
        $this->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'socials', 'id' => 999999]))->assertNotFound();
        $this->postJson(route('admin.crud.duplicate', ['model' => 'Social', 'section' => 'unknown_section', 'id' => 1]))->assertNotFound();

        $this->assertDatabaseCount('news', 0);
        $this->assertDatabaseCount('socials', 0);
    }

    #[Test]
    public function a_guest_cannot_duplicate_on_either_surface(): void
    {
        $news = News::factory()->create();

        $this->post(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]))->assertRedirect(route('admin_login'));
        $this->postJson(route('admin.crud.duplicate', ['model' => 'News', 'section' => 'news', 'id' => $news->id]))->assertUnauthorized();

        $this->assertDatabaseCount('news', 1);
        $this->assertModelExists($news);
    }

    #[Test]
    public function duplicating_news_copies_its_direct_and_pivot_relations(): void
    {
        $tag = Tag::factory()->create();
        $news = News::factory()->hasAttached($tag)->create();
        foreach (['en' => 'Original English', 'it' => 'Original Italian'] as $locale => $title) {
            $translation = $news->translateOrNew($locale);
            $translation->title = $title;
            $translation->created_by = 1;
            $translation->update_by = 1;
        }
        $news->save();
        $sourceTranslations = $news->translations()->orderBy('locale')->get()->toArray();

        $response = $this->actingAs($this->superUser(), 'admin')
            ->post(route('admin_duplicate', ['section' => 'news', 'id' => $news->id]));

        $clone = News::query()->whereKeyNot($news->id)->sole();
        $response->assertRedirect(ma_get_admin_edit_url($clone));
        $this->assertSame(2, $clone->translations()->count());
        foreach ($sourceTranslations as $translation) {
            $copied = $clone->translations()->where('locale', $translation['locale'])->sole();
            $this->assertSame($translation['title'], $copied->title);
            $this->assertNotSame($translation['id'], $copied->id);
            $this->assertSame($clone->id, $copied->news_id);
        }
        $this->assertTrue($clone->tags()->whereKey($tag)->exists());
        $this->assertSame($sourceTranslations, $news->translations()->orderBy('locale')->get()->toArray());
        $this->assertSame([$tag->id], $news->tags()->pluck('tags.id')->all());
    }

    private function superUser(): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));

        return $adminUser;
    }
}
