<?php

namespace Tests\Feature\Component;

use App\eraCms\Tools\Media\ImageCacheKey;
use App\Models\Block;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\View\ComponentAttributeBag;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ImageTemplateRenderingTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryDirectory = storage_path('framework/testing/image-templates-'.uniqid());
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
        imagefill($image, 0, 0, imagecolorallocate($image, 0, 0, 255));
        imagepng($image, $this->temporaryDirectory.'/repository/placeholder.png');
        imagedestroy($image);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryDirectory);

        parent::tearDown();
    }

    #[Test]
    public function product_image_component_renders_the_cached_variant_from_the_products_folder(): void
    {
        $html = $this->blade('<x-website.products.product-image :item="$item" :config="$config" />', [
            'item' => (object) ['image' => 'item.png', 'title' => 'Item'],
            'config' => 'eraCms.image.small',
        ]);

        $prefix = ImageCacheKey::variantPrefix('item.png').'v2_128_96_';
        $html->assertSee('/media/images/cache/products/'.$prefix, false);
        $this->assertCount(1, glob($this->temporaryDirectory.'/cache/products/'.$prefix.'*.jpg'));
    }

    #[Test]
    #[TestWith(['image', 1024])]
    #[TestWith(['image_only', 1920])]
    #[TestWith(['image_full', 1920])]
    public function content_images_keep_their_folder_and_aspect_ratio(string $template, int $width): void
    {
        $block = Block::factory()->make(['image' => 'item.png', 'video' => null]);
        $block->setAttribute('mediaFolder', 'products');

        $html = view('components.website.page-blocks.'.$template, [
            'block' => $block,
            'attributes' => new ComponentAttributeBag,
        ])->render();

        preg_match('/src="([^"]+)"/', $html, $matches);
        $this->assertStringContainsString('/cache/products/', $matches[1]);
        $this->assertStringContainsString('v2_'.$width.'_0_', $matches[1]);
        $cached = $this->temporaryDirectory.'/cache/products/'.basename($matches[1]);
        $this->assertSame([$width, (int) ($width / 2)], array_slice(getimagesize($cached), 0, 2));
    }

    #[Test]
    public function missing_folder_images_display_the_root_placeholder(): void
    {
        $block = Block::factory()->make(['image' => 'missing.png']);
        $block->setAttribute('mediaFolder', 'products');

        $html = view('components.website.page-blocks.image', [
            'block' => $block,
            'attributes' => new ComponentAttributeBag,
        ])->render();

        preg_match('/src="([^"]+)"/', $html, $matches);
        $this->assertStringContainsString('/cache/products/', $matches[1]);
        $image = imagecreatefromjpeg($this->temporaryDirectory.'/cache/products/'.basename($matches[1]));
        $pixel = imagecolorsforindex($image, imagecolorat($image, 0, 0));
        $this->assertGreaterThan(240, $pixel['blue']);
        $this->assertLessThan(15, $pixel['red']);
        imagedestroy($image);
    }

    #[Test]
    public function no_gallery_images_still_read_the_root_instead_of_the_model_folder(): void
    {
        $item = Block::factory()->make(['image' => 'source.png', 'video' => null]);

        $html = view('components.website.partials.page-media-block-no-gallery', compact('item'))->render();

        $this->assertStringContainsString('src="'.era_image_url('source.png', config('eraCms.image.medium')).'"', $html);
    }

    #[Test]
    public function lightbox_links_keep_the_original_while_displaying_an_optimized_thumbnail(): void
    {
        $this->app->usePublicPath($this->temporaryDirectory.'/repository');
        config(['eraCms.admin.path.assets' => '', 'eraCms.admin.path.img_repository' => '']);
        $item = (object) ['file_name' => 'source.png', 'alt' => 'Photo', 'title' => 'Photo'];
        $thumbnail = era_image_url('source.png', ['w' => 600, 'h' => 400, 'q' => 70]);

        $html = view('components.website.media.thumbnail', [
            'attributes' => new ComponentAttributeBag,
            'shouldShowThumbnailGallery' => fn (): bool => true,
            'getThumbnailConfig' => fn (): array => ['grid_cols_mobile' => 1, 'grid_cols_tablet' => 2, 'grid_cols_desktop' => 4],
            'getThumbnailGallery' => fn () => collect([$item]),
            'getOptimizedImageUrl' => fn (string $file): string => $thumbnail,
        ])->render();

        $this->assertStringContainsString('href="'.asset('source.png').'" class="lightbox"', $html);
        $this->assertStringContainsString('src="'.$thumbnail.'"', $html);
    }
}
