<?php

namespace Tests\Unit;

use App\eraCms\Domain\Block\Resources\BlockResource;
use App\eraCms\Tools\Media\ImageCacheKey;
use App\eraCms\Tools\Media\ImageTransformer;
use App\eraCms\Tools\Media\ImageVariantRequest;
use App\Models\Block;
use App\Models\Domain;
use App\Models\HpSlider;
use App\Models\Media;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EraImageUrlHelperTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryDirectory = storage_path('framework/testing/era-image-url-'.uniqid());
        File::makeDirectory($this->temporaryDirectory.'/repository/products', 0755, true);
        File::makeDirectory($this->temporaryDirectory.'/cache', 0755, true);

        config([
            'eraCms.admin.path.img_repository' => $this->temporaryDirectory.'/repository/',
            'eraCms.admin.path.img_save' => $this->temporaryDirectory.'/cache/',
            'eraCms.image.source_prefix' => '',
            'filesystems.disks.media.root' => $this->temporaryDirectory.'/repository',
            'filesystems.disks.images_cache.root' => $this->temporaryDirectory.'/cache',
        ]);

        $image = imagecreatetruecolor(80, 40);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));
        imagepng($image, $this->temporaryDirectory.'/repository/source.png');
        imagepng($image, $this->temporaryDirectory.'/repository/products/item.png');
        imagedestroy($image);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryDirectory);

        parent::tearDown();
    }

    #[Test]
    public function it_generates_the_variant_and_returns_its_public_url(): void
    {
        $url = era_image_url('source.png', ['w' => 40, 'h' => 20, 'c' => 'cover', 'format' => 'jpg', 'q' => 80]);

        $cachedImages = glob($this->temporaryDirectory.'/cache/'.ImageCacheKey::variantPrefix('source.png').'v2_40_20_cover_*.jpg');
        $this->assertCount(1, $cachedImages);
        $this->assertSame([40, 20], array_slice(getimagesize($cachedImages[0]), 0, 2));
        $this->assertSame(asset('/media/images/cache/'.basename($cachedImages[0])), $url);
    }

    #[Test]
    public function it_uses_the_transformer_bound_in_the_container(): void
    {
        $transformer = new class implements ImageTransformer
        {
            public bool $wasCalled = false;

            public function transform(string $sourcePath, ImageVariantRequest $request): string
            {
                $this->wasCalled = true;

                return file_get_contents($sourcePath);
            }
        };
        $this->app->instance(ImageTransformer::class, $transformer);

        era_image_url('source.png', ['format' => 'png']);

        $this->assertTrue($transformer->wasCalled);
    }

    #[Test]
    public function it_generates_the_variant_inside_the_requested_folder(): void
    {
        $url = era_image_url('item.png', ['w' => 40, 'h' => 20, 'format' => 'jpg'], 'products');

        $cachedImages = glob($this->temporaryDirectory.'/cache/products/'.ImageCacheKey::variantPrefix('item.png').'v2_40_20_*.jpg');
        $this->assertCount(1, $cachedImages);
        $this->assertSame(asset('/media/images/cache/products/'.basename($cachedImages[0])), $url);
    }

    #[Test]
    public function image_on_the_fly_returns_a_resized_data_uri(): void
    {
        $dataUri = ma_get_image_on_the_fly('source.png', 20, 20, 'jpg');
        $binary = base64_decode(substr($dataUri, strpos($dataUri, ',') + 1), true);

        $this->assertStringStartsWith('data:image/jpg;base64,', $dataUri);
        $this->assertSame([20, 20], array_slice(getimagesizefromstring($binary), 0, 2));
    }

    #[Test]
    public function cached_image_on_the_fly_returns_a_resized_data_uri(): void
    {
        $dataUri = ma_get_image_on_the_fly_cached('source.png', 20, 10, 'png');
        $binary = base64_decode(substr($dataUri, strpos($dataUri, ',') + 1), true);

        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
        $this->assertSame([20, 10], array_slice(getimagesizefromstring($binary), 0, 2));
        // the variant is cached on the images cache disk (fit=1 -> fill)
        $this->assertCount(1, glob($this->temporaryDirectory.'/cache/'.ImageCacheKey::variantPrefix('source.png').'v2_20_10_fill_*.png'));
    }

    #[Test]
    public function media_preview_thumb_renders_through_the_new_pipeline(): void
    {
        $media = new Media;
        $media->file_name = 'source.png';

        $url = $media->preview_thumb;

        $prefix = ImageCacheKey::variantPrefix('source.png').'v2_100_100_';
        $this->assertStringContainsString('/media/images/cache/'.$prefix, $url);
        $this->assertCount(1, glob($this->temporaryDirectory.'/cache/'.$prefix.'*.jpg'));
    }

    #[Test]
    public function media_preview_uses_medium_and_accessors_keep_their_property_contracts(): void
    {
        $media = Media::factory()->library()->make(['file_name' => 'source.png']);

        $this->assertSame(era_image_url('source.png', config('eraCms.image.medium')), $media->preview);
        $cached = $this->temporaryDirectory.'/cache/'.basename($media->preview);
        $this->assertSame([1024, 512], array_slice(getimagesize($cached), 0, 2));
        $this->assertSame('', Media::factory()->library()->make(['file_name' => ''])->preview_thumb);
        $media->setRelation('media_category', Domain::factory()->make(['title' => 'Gallery']));
        $this->assertSame('Gallery', $media->category);
        $media->setRelation('media_category', null);
        $this->assertNull($media->category);
    }

    #[Test]
    public function block_resource_keeps_the_admin_thumbnail_property_after_accessor_migration(): void
    {
        $block = Block::factory()->make();
        $media = Media::factory()->library()->make(['file_name' => 'source.png']);
        $block->setRelation('imageMedia', $media);

        $this->assertSame($media->preview_thumb, new BlockResource($block)->toArray(request())['image_url']);
        $block->setRelation('imageMedia', null);
        $this->assertNull(new BlockResource($block)->toArray(request())['image_url']);
    }

    #[Test]
    public function variant_image_urls_are_empty_when_the_source_file_is_missing(): void
    {
        File::copy($this->temporaryDirectory.'/repository/source.png', $this->temporaryDirectory.'/repository/placeholder.png');
        $variant = new ProductVariant;
        $variant->image = 'missing.png';

        $this->assertSame('', $variant->image_url);
        $this->assertSame('', $variant->image_thumb_url);

        File::ensureDirectoryExists($this->temporaryDirectory.'/repository/'.$variant->getMediaFolder());
        File::copy($this->temporaryDirectory.'/repository/source.png', $this->temporaryDirectory.'/repository/'.$variant->getMediaFolder().'/missing.png');

        $this->assertStringContainsString(ImageCacheKey::variantPrefix('missing.png'), $variant->image_url);
        $this->assertStringContainsString(ImageCacheKey::variantPrefix('missing.png'), $variant->image_thumb_url);
    }

    #[Test]
    public function hp_slider_image_url_renders_through_the_new_pipeline(): void
    {
        $slider = new HpSlider;
        $slider->image = 'source.png';

        $url = $slider->image_url;

        $this->assertStringContainsString(
            '/media/images/cache/'.ImageCacheKey::variantPrefix('source.png').'v2_1920_600_cover_center_ffffff_70_',
            $url
        );
        $this->assertSame('', (new HpSlider)->image_url);
    }

    #[Test]
    public function the_variant_url_follows_the_configured_public_path_prefix(): void
    {
        config(['filesystems.disks.images_cache.url' => '/public/media/images/cache']);

        $url = era_image_url('source.png', ['w' => 40, 'h' => 20, 'format' => 'jpg']);

        $this->assertStringContainsString('/public/media/images/cache/', $url);
    }
}
