<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HelperFeatureTest extends TestCase
{
    #[Test]
    public function its_possible_get_a_model_from_string(): void
    {
        $this->assertInstanceOf(Article::class, getModelFromString('Article'));
        $this->assertInstanceOf(Article::class, getModelFromString(Article::class));
    }

    #[Test]
    public function it_rejects_an_invalid_model_class(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        getModelFromString('MissingModel');
    }

    #[Test]
    public function it_resolves_repository_images_from_the_public_directory(): void
    {
        $repository = 'media/images/helper-test-'.uniqid().'/';
        $repositoryPath = public_path($repository);
        File::makeDirectory($repositoryPath, 0755, true);
        File::put($repositoryPath.'existing.jpg', 'image');
        config(['eraCms.admin.path.img_repository' => $repository]);

        try {
            $this->assertSame(asset($repository.'existing.jpg'), ma_get_image_path_from_repository('existing.jpg'));
            $media = Media::factory()->library()->make(['file_name' => 'existing.jpg']);
            $this->assertSame(asset($repository.'existing.jpg'), $media->url());
            $this->assertSame(asset($repository.'existing.jpg'), $media->path());
            $media->file_name = 'missing.jpg';
            $this->assertSame(asset($repository.'placeholder.png'), $media->url());
            $this->assertSame(asset($repository.'placeholder.png'), $media->path());
            $media->collection_name = 'unsupported';
            $this->assertNull($media->url());
            $this->assertNull($media->path());
            $this->assertSame(asset($repository.'placeholder.png'), ma_get_image_path_from_repository('missing.jpg'));
        } finally {
            File::deleteDirectory($repositoryPath);
        }
    }

    #[Test]
    public function media_helpers_build_absolute_urls_when_the_asset_origin_is_relative(): void
    {
        // ASSET_URL=/ as the container hands it over: useAssetOrigin() would normalise '/' away
        (fn () => $this->assetRoot = '/')->call(URL::getFacadeRoot());

        $root = url('/').'/';
        $this->assertStringStartsWith($root, ma_get_doc_from_repository('listino.pdf'));
        $this->assertStringStartsWith($root, ma_get_video_from_repository('spot.mp4'));
        $this->assertStringStartsWith($root, ma_get_upload_from_repository('allegato.pdf'));
        $this->assertStringStartsWith($root, ma_get_file_from_storage('foto.jpg'));
        $this->assertStringStartsWith($root, ma_get_image_path_from_repository('missing.jpg'));
    }

    #[Test]
    public function media_urls_are_built_on_app_url_whatever_its_trailing_slash(): void
    {
        config(['app.url' => 'https://sito.test/']);

        $this->assertSame('https://sito.test/public/media/docs/listino.pdf', era_media_url('/public/media/docs/listino.pdf'));
        $this->assertSame('https://cdn.test/media/foto.jpg', era_media_url('https://cdn.test/media/foto.jpg'));
    }

    #[Test]
    public function it_resolves_repository_images_when_the_path_carries_the_public_prefix(): void
    {
        $folder = 'media/images/helper-test-'.uniqid().'/';
        $repositoryPath = public_path($folder);
        File::makeDirectory($repositoryPath, 0755, true);
        File::put($repositoryPath.'existing.jpg', 'image');
        config([
            'eraCms.admin.path.assets' => 'public/',
            'eraCms.admin.path.img_repository' => 'public/'.$folder,
        ]);

        try {
            $this->assertSame(asset('public/'.$folder.'existing.jpg'), ma_get_image_path_from_repository('existing.jpg'));
            $media = Media::factory()->library()->make(['file_name' => 'existing.jpg']);
            $this->assertSame(asset('public/'.$folder.'existing.jpg'), $media->url());
            $this->assertSame(asset('public/'.$folder.'existing.jpg'), $media->path());
            $this->assertSame(asset('public/'.$folder.'placeholder.png'), ma_get_image_path_from_repository('missing.jpg'));
        } finally {
            File::deleteDirectory($repositoryPath);
        }
    }

    #[Test]
    public function it_builds_an_impersonation_url_for_a_model(): void
    {
        $user = new User;
        $user->id = 42;

        $this->assertSame(
            url(admin_resolve_route('/impersonate').'/users/42'),
            ma_get_admin_impersonate_url($user),
        );
    }

    #[Test]
    public function preview_prefers_a_models_permalink_without_reading_its_slug(): void
    {
        $model = $this->modelWithPermalink();

        $this->assertSame(url('/custom-preview'), ma_get_admin_preview_url($model));
    }

    #[Test]
    public function preview_asks_for_the_content_locale_not_the_admin_interface_one(): void
    {
        app()->setLocale('en');
        $model = $this->modelWithPermalink();

        ma_get_admin_preview_url($model);

        $this->assertSame(config('app.locale'), $model->requestedLocale);
    }

    #[Test]
    public function preview_honours_an_explicit_locale(): void
    {
        $model = $this->modelWithPermalink();

        ma_get_admin_preview_url($model, 'en');

        $this->assertSame('en', $model->requestedLocale);
    }

    private function modelWithPermalink(): Model
    {
        return new class extends Model
        {
            public ?string $requestedLocale = null;

            public function getPermalink(?string $locale = null): string
            {
                $this->requestedLocale = $locale;

                return url('/custom-preview');
            }

            public function getSlugAttribute(): never
            {
                throw new \LogicException('The slug should not be read.');
            }
        };
    }

    #[Test]
    public function preview_uses_the_slug_when_the_model_has_no_permalink(): void
    {
        $user = new User;
        $user->setAttribute('slug', 'profile');

        $this->assertStringEndsWith('/users/profile', ma_get_admin_preview_url($user));
    }
}
