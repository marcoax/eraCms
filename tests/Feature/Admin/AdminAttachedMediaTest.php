<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Media;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The media modal and the delete buttons of a record's galleries go through
 * `admin.api.attached_media.*`, authorized by the record's section.
 */
class AdminAttachedMediaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rolesAndCollections(): array
    {
        return [
            'admin, image' => ['admin', 'images'],
            'admin, document' => ['admin', 'docs'],
            'user, image' => ['user', 'images'],
            'user, document' => ['user', 'docs'],
        ];
    }

    #[Test]
    #[DataProvider('rolesAndCollections')]
    public function an_editor_of_the_record_opens_renames_and_deletes_its_media(string $role, string $collection): void
    {
        $this->signInAs($role);
        $article = Article::factory()->create();
        $media = $this->mediaOf($article, $collection);

        $this->getJson($this->url('edit', $article, $media))
            ->assertOk()
            ->assertJsonPath('data.id', $media->id);

        $this->postJson($this->url('update', $article, $media), ['title' => 'Renamed'])->assertOk();
        $this->assertSame('Renamed', $media->fresh()->title);

        $this->deleteJson($this->url('destroy', $article, $media))
            ->assertOk()
            ->assertJson(['status' => 'OK']);
        $this->assertModelMissing($media);
    }

    #[Test]
    public function a_media_the_record_does_not_own_is_not_found(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $foreign = $this->mediaOf(Article::factory()->create(), 'images');
        $library = Media::factory()->library()->create();

        foreach ([$foreign, $library] as $media) {
            $this->getJson($this->url('edit', $article, $media))->assertNotFound();
            $this->postJson($this->url('update', $article, $media), ['title' => 'Renamed'])->assertNotFound();
            $this->deleteJson($this->url('destroy', $article, $media))->assertNotFound();

            $this->assertNotSame('Renamed', $media->fresh()->title);
        }
    }

    #[Test]
    public function a_section_the_user_has_no_role_on_is_forbidden(): void
    {
        config(['eraCms.admin.list.section.articles.roles' => ['su']]);
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->mediaOf($article, 'images');

        $this->getJson($this->url('edit', $article, $media))->assertForbidden();
        $this->postJson($this->url('update', $article, $media), ['title' => 'Renamed'])->assertForbidden();
        $this->deleteJson($this->url('destroy', $article, $media))->assertForbidden();

        $this->assertModelExists($media);
        $this->assertNotSame('Renamed', $media->fresh()->title);
    }

    #[Test]
    public function an_unknown_section_is_not_found(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->mediaOf($article, 'images');

        $this->deleteJson(route('admin.api.attached_media.destroy', ['section' => 'missing', 'id' => $article->id, 'media' => $media->id]))
            ->assertNotFound();

        $this->assertModelExists($media);
    }

    #[Test]
    public function the_modal_validates_against_the_media_field_spec(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->mediaOf($article, 'images');

        $this->postJson($this->url('update', $article, $media), ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    #[Test]
    public function the_gallery_delete_button_names_the_record_and_the_media(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->mediaOf($article, 'docs');

        $this->get('/'.config('eraCms.admin.option.path')."/api/updateHtml/articles/{$article->id}/docs")
            ->assertOk()
            ->assertSee('data-record-id="'.$article->id.'"', false)
            ->assertSee('data-media-id="'.$media->id.'"', false);
    }

    private function signInAs(string $role): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => $role, 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }

    private function mediaOf(Article $article, string $collection): Media
    {
        return Media::factory()->create([
            'model_id' => $article->id,
            'model_type' => Article::class,
            'collection_name' => $collection,
        ]);
    }

    private function url(string $action, Article $article, Media $media): string
    {
        return route("admin.api.attached_media.{$action}", ['section' => 'articles', 'id' => $article->id, 'media' => $media->id]);
    }
}
