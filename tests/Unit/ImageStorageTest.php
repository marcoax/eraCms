<?php

namespace Tests\Unit;

use App\eraCms\Tools\Media\ImageCacheKey;
use App\eraCms\Tools\Media\ImageStorage;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImageStorageTest extends TestCase
{
    private ImageStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Storage::fake('images_cache', ['url' => '/media/images/cache']);

        $this->storage = new ImageStorage(
            sourceDisk: 'media',
            sourcePrefix: 'images',
            cacheDisk: 'images_cache',
        );
    }

    #[Test]
    public function it_finds_sources_under_the_prefix_and_optional_folder(): void
    {
        Storage::disk('media')->put('images/pic.png', 'root-image');
        Storage::disk('media')->put('images/gallery/pic.png', 'folder-image');

        $this->assertTrue($this->storage->sourceExists('pic.png'));
        $this->assertTrue($this->storage->sourceExists('pic.png', 'gallery'));
        $this->assertFalse($this->storage->sourceExists('missing.png'));
        $this->assertFalse($this->storage->sourceExists('pic.png', 'other'));
    }

    #[Test]
    public function it_returns_the_absolute_source_path_for_the_decoder(): void
    {
        Storage::disk('media')->put('images/gallery/pic.png', 'folder-image');

        $this->assertSame(
            Storage::disk('media')->path('images/gallery/pic.png'),
            $this->storage->sourcePath('pic.png', 'gallery')
        );
        $this->assertSame(
            Storage::disk('media')->path('images/pic.png'),
            $this->storage->sourcePath('pic.png')
        );
    }

    #[Test]
    public function it_exposes_the_source_revision_as_last_modified_time_and_size(): void
    {
        Storage::disk('media')->put('images/pic.png', 'root-image');

        $this->assertSame(
            Storage::disk('media')->lastModified('images/pic.png').'-'.Storage::disk('media')->size('images/pic.png'),
            $this->storage->sourceRevision('pic.png')
        );
    }

    #[Test]
    public function source_revision_changes_when_size_changes_at_the_same_modified_time(): void
    {
        $disk = Storage::disk('media');
        $path = 'images/pic.png';
        $modifiedAt = 1_717_840_000;

        $disk->put($path, 'first');
        touch($disk->path($path), $modifiedAt);
        $firstRevision = $this->storage->sourceRevision('pic.png');

        $disk->put($path, 'second-version');
        touch($disk->path($path), $modifiedAt);
        $secondRevision = $this->storage->sourceRevision('pic.png');

        $this->assertSame($modifiedAt.'-5', $firstRevision);
        $this->assertSame($modifiedAt.'-14', $secondRevision);
        $this->assertNotSame($firstRevision, $secondRevision);
    }

    #[Test]
    public function it_stores_and_finds_variants_in_the_cache_disk(): void
    {
        $this->assertFalse($this->storage->variantExists('pic_png_40_20_cover_70.jpg', 'gallery'));

        $this->storage->storeVariant('pic_png_40_20_cover_70.jpg', 'variant-bytes', 'gallery');

        $this->assertTrue($this->storage->variantExists('pic_png_40_20_cover_70.jpg', 'gallery'));
        Storage::disk('images_cache')->assertExists('gallery/pic_png_40_20_cover_70.jpg');
        $this->assertSame('variant-bytes', $this->storage->variantContents('pic_png_40_20_cover_70.jpg', 'gallery'));
    }

    #[Test]
    public function it_purges_only_the_variants_of_the_given_source(): void
    {
        $picPrefix = ImageCacheKey::variantPrefix('pic.png');
        $otherPrefix = ImageCacheKey::variantPrefix('other.png');
        Storage::disk('images_cache')->put($picPrefix.'20_10_cover_70.png', 'a');
        Storage::disk('images_cache')->put($picPrefix.'40_20_cover_70.jpg', 'b');
        Storage::disk('images_cache')->put($otherPrefix.'20_10_cover_70.png', 'c');

        $this->storage->purgeVariants('pic.png');

        Storage::disk('images_cache')->assertMissing($picPrefix.'20_10_cover_70.png');
        Storage::disk('images_cache')->assertMissing($picPrefix.'40_20_cover_70.jpg');
        Storage::disk('images_cache')->assertExists($otherPrefix.'20_10_cover_70.png');
    }

    #[Test]
    public function it_purges_the_source_variants_across_every_folder(): void
    {
        $picPrefix = ImageCacheKey::variantPrefix('pic.png');
        $otherPrefix = ImageCacheKey::variantPrefix('other.png');
        Storage::disk('images_cache')->put($picPrefix.'20_10_cover_70.png', 'root');
        Storage::disk('images_cache')->put('gallery/'.$picPrefix.'20_10_cover_70.png', 'folder');
        Storage::disk('images_cache')->put('products/'.$picPrefix.'40_20_cover_70.jpg', 'nested');
        Storage::disk('images_cache')->put('gallery/'.$otherPrefix.'20_10_cover_70.png', 'other');

        $this->storage->purgeVariants('pic.png');

        Storage::disk('images_cache')->assertMissing($picPrefix.'20_10_cover_70.png');
        Storage::disk('images_cache')->assertMissing('gallery/'.$picPrefix.'20_10_cover_70.png');
        Storage::disk('images_cache')->assertMissing('products/'.$picPrefix.'40_20_cover_70.jpg');
        Storage::disk('images_cache')->assertExists('gallery/'.$otherPrefix.'20_10_cover_70.png');
    }

    #[Test]
    public function purge_does_not_delete_a_distinct_source_with_the_same_readable_prefix(): void
    {
        $firstPrefix = ImageCacheKey::variantPrefix('my.photo.png');
        $secondPrefix = ImageCacheKey::variantPrefix('my_photo.png');
        Storage::disk('images_cache')->put($firstPrefix.'variant.png', 'first');
        Storage::disk('images_cache')->put($secondPrefix.'variant.png', 'second');

        $this->storage->purgeVariants('my.photo.png');

        Storage::disk('images_cache')->assertMissing($firstPrefix.'variant.png');
        Storage::disk('images_cache')->assertExists($secondPrefix.'variant.png');
    }

    #[Test]
    public function it_purges_variants_written_with_the_legacy_key(): void
    {
        $otherPrefix = ImageCacheKey::variantPrefix('other.png');
        Storage::disk('images_cache')->put('pic_png_v2_20_10_cover_center_ffffff_70_123.png', 'legacy');
        Storage::disk('images_cache')->put('gallery/pic_png_v2_40_20_cover_center_ffffff_70_123.jpg', 'legacy nested');
        Storage::disk('images_cache')->put('other_png_v2_20_10_cover_center_ffffff_70_123.png', 'legacy other');
        Storage::disk('images_cache')->put($otherPrefix.'20_10_cover_70.png', 'current other');

        $this->storage->purgeVariants('pic.png');

        Storage::disk('images_cache')->assertMissing('pic_png_v2_20_10_cover_center_ffffff_70_123.png');
        Storage::disk('images_cache')->assertMissing('gallery/pic_png_v2_40_20_cover_center_ffffff_70_123.jpg');
        Storage::disk('images_cache')->assertExists('other_png_v2_20_10_cover_center_ffffff_70_123.png');
        Storage::disk('images_cache')->assertExists($otherPrefix.'20_10_cover_70.png');
    }

    #[Test]
    public function it_preserves_the_public_cache_urls(): void
    {
        $this->assertSame(
            '/media/images/cache/pic_png_40_20_cover_70.jpg',
            $this->storage->variantUrl('pic_png_40_20_cover_70.jpg')
        );
        $this->assertSame(
            '/media/images/cache/gallery/pic_png_40_20_cover_70.jpg',
            $this->storage->variantUrl('pic_png_40_20_cover_70.jpg', 'gallery')
        );
    }
}
