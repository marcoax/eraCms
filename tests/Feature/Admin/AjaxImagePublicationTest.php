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
 * The image gallery of the edit page publishes or hides one image of the record through `admin.api.image_publication`.
 */
class AjaxImagePublicationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_admin_hides_and_republishes_an_image_of_the_record_changing_nothing_else(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->imageOf($article, ['is_active' => 1, 'sort' => 30, 'media_category_id' => null]);

        $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 0])
            ->assertOk()
            ->assertJson(['status' => 'OK'])
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.is_active', false);

        $hidden = $media->fresh();
        $this->assertSame(0, (int) $hidden->is_active);
        $this->assertSame(30, $hidden->sort);
        $this->assertSame($article->id, (int) $hidden->model_id);
        $this->assertSame($media->file_name, $hidden->file_name);

        $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 1])
            ->assertOk()->assertJsonPath('data.is_active', true);

        $this->assertSame(1, (int) $media->fresh()->is_active);
    }

    #[Test]
    public function a_super_user_can_hide_an_image(): void
    {
        $this->signInAs('su');
        $article = Article::factory()->create();
        $media = $this->imageOf($article, ['is_active' => 1]);

        $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 0])->assertOk();

        $this->assertSame(0, (int) $media->fresh()->is_active);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidPublicationValues(): array
    {
        return [
            'missing' => [null],
            'out of range' => [2],
            'not a flag' => ['yes'],
        ];
    }

    #[Test]
    #[DataProvider('invalidPublicationValues')]
    public function it_rejects_a_value_other_than_zero_or_one(mixed $value): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->imageOf($article, ['is_active' => 1]);

        $this->patchJson($this->publicationUrl($article), array_filter(['media' => $media->id, 'is_active' => $value], fn ($item) => $item !== null))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $this->assertSame(1, (int) $media->fresh()->is_active);
    }

    #[Test]
    public function a_guest_cannot_change_the_publication(): void
    {
        $article = Article::factory()->create();
        $media = $this->imageOf($article, ['is_active' => 1]);

        $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 0])
            ->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertSame(1, (int) $media->fresh()->is_active);
    }

    #[Test]
    public function a_role_other_than_super_user_or_admin_cannot_change_the_publication_even_with_section_access(): void
    {
        $this->signInAs('user');
        $article = Article::factory()->create();
        $media = $this->imageOf($article, ['is_active' => 1]);

        $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 0])->assertForbidden();

        $this->assertSame(1, (int) $media->fresh()->is_active);
    }

    #[Test]
    public function an_admin_without_access_to_the_section_cannot_change_the_publication(): void
    {
        config(['eraCms.admin.list.section.articles.roles' => ['su']]);
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $media = $this->imageOf($article, ['is_active' => 1]);

        $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 0])->assertForbidden();

        $this->assertSame(1, (int) $media->fresh()->is_active);
    }

    #[Test]
    public function it_only_changes_images_of_the_record(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $foreign = $this->imageOf(Article::factory()->create(), ['is_active' => 1]);
        $document = $this->imageOf($article, ['is_active' => 1, 'collection_name' => 'docs', 'file_name' => 'list.pdf', 'file_ext' => 'pdf']);
        $library = Media::factory()->library()->create(['is_active' => 1]);

        foreach ([$foreign, $document, $library] as $media) {
            $this->patchJson($this->publicationUrl($article), ['media' => $media->id, 'is_active' => 0])->assertNotFound();
            $this->assertSame(1, (int) $media->fresh()->is_active);
        }

        $this->patchJson($this->publicationUrl($article), ['media' => 999999, 'is_active' => 0])->assertNotFound();
    }

    #[Test]
    public function each_gallery_image_shows_a_switch_with_its_saved_state(): void
    {
        $this->signInAs('admin');
        $article = Article::factory()->create();
        $published = $this->imageOf($article, ['is_active' => 1]);
        $hidden = $this->imageOf($article, ['is_active' => 0]);
        $this->imageOf($article, ['collection_name' => 'docs', 'file_name' => 'list.pdf', 'file_ext' => 'pdf']);

        $this->get(route('admin_edit', ['section' => 'articles', 'id' => $article->id]))
            ->assertOk()
            ->assertSee('data-publication-url="'.$this->publicationUrl($article).'"', false);

        $gallery = $this->get('/'.config('eraCms.admin.option.path')."/api/updateHtml/articles/{$article->id}/images")->assertOk();
        $gallery->assertSee(trans('admin.media.published'));
        $gallery->assertSeeInOrder(['data-media-id="'.$published->id.'"', 'aria-checked="true"'], false);
        $gallery->assertSeeInOrder(['data-media-id="'.$hidden->id.'"', 'aria-checked="false"'], false);

        $this->get('/'.config('eraCms.admin.option.path')."/api/updateHtml/articles/{$article->id}/docs")
            ->assertOk()
            ->assertDontSee('data-role="publish-media"', false);
    }

    private function signInAs(string $role): void
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'it']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => $role, 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function imageOf(Article $article, array $attributes = []): Media
    {
        return Media::factory()->create([
            'model_id' => $article->id,
            'model_type' => Article::class,
            ...$attributes,
        ]);
    }

    private function publicationUrl(Article $article): string
    {
        return route('admin.api.image_publication', ['section' => 'articles', 'id' => $article->id]);
    }
}
