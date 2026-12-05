<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Domain;
use App\Models\Media;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminMediaTabRenderingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_media_category_is_chosen_with_chips_that_default_to_no_category(): void
    {
        $this->signInAsAdmin();
        $category = Domain::factory()->create(['domain' => 'imagetype', 'title' => 'Gallery']);
        $article = Article::factory()->create();

        $response = $this->get(route('admin_edit', ['section' => 'articles', 'id' => $article->id]));

        $response->assertOk();
        $response->assertSee('<input type="radio" name="myImgType" value="" class="sr-only" checked />', false);
        $response->assertSeeInOrder([
            trans('admin.media.no_category'),
            '<input type="radio" name="myImgType" value="'.$category->id.'" class="sr-only" />',
            'Gallery',
        ], false);
        $response->assertDontSee('<select id="myImgType"', false);
        $response->assertSee('data-media-filter', false);
        $response->assertSee('aria-pressed="false"', false);
        $response->assertSee('<admin-tooltip text="'.e(trans('admin.media.filter_help')).'">', false);
    }

    #[Test]
    public function the_reloaded_galleries_show_an_empty_state_when_the_record_has_no_media(): void
    {
        $this->signInAsAdmin();
        $article = Article::factory()->create();

        $this->get($this->galleryUrl('images', $article))
            ->assertOk()
            ->assertSee('class="sort-disabled media-empty"', false)
            ->assertSee(trans('admin.media.no_images'));
        $this->get($this->galleryUrl('docs', $article))
            ->assertOk()
            ->assertSee('class="sort-disabled media-empty"', false)
            ->assertSee(trans('admin.media.no_documents'));
    }

    #[Test]
    public function a_document_row_shows_its_type_icon_extension_and_size(): void
    {
        $this->signInAsAdmin();
        $article = Article::factory()->create();
        Media::factory()->create([
            'model_id' => $article->id,
            'model_type' => Article::class,
            'collection_name' => 'docs',
            'file_name' => 'price-list.pdf',
            'file_ext' => 'pdf',
            'size' => 2048,
            'media_category_id' => null,
        ]);

        $this->get($this->galleryUrl('docs', $article))
            ->assertOk()
            ->assertSee('fa-file-pdf', false)
            ->assertSee('PDF · 2 KB')
            ->assertSee('data-role="move-media" data-direction="up"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('data-media-category=""', false)
            ->assertDontSee('<admin-image-preview', false)
            ->assertDontSee(trans('admin.media.no_documents'));
    }

    #[Test]
    #[TestWith([true])]
    #[TestWith([false])]
    public function images_offer_a_modal_preview_from_thumbnail_and_eye_on_the_edit_page_and_after_a_gallery_reload(bool $sourceExists): void
    {
        Storage::fake('media');
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/placeholder.png', UploadedFile::fake()->image('placeholder.png')->get());
        if ($sourceExists) {
            Storage::disk('media')->put('images/photo.jpg', UploadedFile::fake()->image('photo.jpg', 80, 40)->get());
        }
        $this->signInAsAdmin();
        $article = Article::factory()->create();
        $title = 'Foto "estate" <img onerror="alert(1)">';
        $category = Domain::factory()->create(['domain' => 'imagetype']);
        $media = Media::factory()->create([
            'model_id' => $article->id,
            'model_type' => Article::class,
            'collection_name' => 'images',
            'file_name' => 'photo.jpg',
            'media_category_id' => $category->id,
        ]);
        foreach (array_keys(config('app.locales')) as $locale) {
            $media->translateOrNew($locale)->title = $title;
        }
        $media->save();

        foreach ([route('admin_edit', ['section' => 'articles', 'id' => $article->id]), $this->galleryUrl('images', $article)] as $url) {
            $response = $this->get($url);
            $previewUrl = era_image_url($media->file_name, config('eraCms.image.medium'));
            $this->assertSame(2, substr_count($response->getContent(), 'src="'.$previewUrl.'"'));
            $response->assertSee('<admin-image-preview', false)
                ->assertSee('thumbnail="'.era_image_url($media->file_name, config('eraCms.image.admin')).'"', false)
                ->assertSee('close-label="'.trans('website.close').'"', false)
                ->assertSee('title="'.e($title).'"', false)
                ->assertSee('data-media-category="'.$category->id.'"', false)
                ->assertDontSee('<a href="'.asset(config('eraCms.admin.path.img_repository').$media->file_name).'" target="_blank"', false);
        }
    }

    private function galleryUrl(string $mediaType, Article $article): string
    {
        return '/'.config('eraCms.admin.option.path')."/api/updateHtml/articles/{$article->id}/{$mediaType}";
    }

    private function signInAsAdmin(): void
    {
        $adminUser = AdminUser::factory()->create();
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }
}
