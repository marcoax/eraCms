<?php

namespace Tests\Unit;

use App\eraCms\Domain\Media\Action\DeleteMediaFromDisk;
use App\eraCms\Tools\Media\ImageCacheKey;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DeleteMediaFromDiskTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Storage::fake('images_cache', ['url' => '/media/images/cache']);
    }

    private function makeMedia(string $fileName): Media
    {
        return (new Media)->forceFill([
            'collection_name' => 'images',
            'file_name' => $fileName,
            'disk' => 'media',
        ]);
    }

    #[Test]
    public function deleting_an_image_purges_its_cached_variants(): void
    {
        $picPrefix = ImageCacheKey::variantPrefix('pic.png');
        $otherPrefix = ImageCacheKey::variantPrefix('other.png');
        Storage::disk('media')->put('images/pic.png', 'original');
        Storage::disk('images_cache')->put($picPrefix.'20_10_cover_70.png', 'variant');
        Storage::disk('images_cache')->put($picPrefix.'40_20_cover_80.jpg', 'variant');
        Storage::disk('images_cache')->put($otherPrefix.'20_10_cover_70.png', 'variant');

        $deleted = (new DeleteMediaFromDisk($this->makeMedia('pic.png'), log: false))->execute();

        $this->assertTrue($deleted);
        Storage::disk('media')->assertMissing('images/pic.png');
        Storage::disk('images_cache')->assertMissing($picPrefix.'20_10_cover_70.png');
        Storage::disk('images_cache')->assertMissing($picPrefix.'40_20_cover_80.jpg');
        Storage::disk('images_cache')->assertExists($otherPrefix.'20_10_cover_70.png');
    }

    #[Test]
    public function it_purges_variants_stored_under_a_subfolder(): void
    {
        $picPrefix = ImageCacheKey::variantPrefix('pic.png');
        $otherPrefix = ImageCacheKey::variantPrefix('other.png');
        Storage::disk('media')->put('images/pic.png', 'original');
        Storage::disk('images_cache')->put('products/'.$picPrefix.'20_10_cover_70.png', 'variant');
        Storage::disk('images_cache')->put('products/'.$otherPrefix.'20_10_cover_70.png', 'variant');

        $deleted = (new DeleteMediaFromDisk($this->makeMedia('pic.png'), log: false))->execute();

        $this->assertTrue($deleted);
        Storage::disk('images_cache')->assertMissing('products/'.$picPrefix.'20_10_cover_70.png');
        Storage::disk('images_cache')->assertExists('products/'.$otherPrefix.'20_10_cover_70.png');
    }

    #[Test]
    public function a_missing_original_deletes_nothing(): void
    {
        $picPrefix = ImageCacheKey::variantPrefix('pic.png');
        Storage::disk('images_cache')->put($picPrefix.'20_10_cover_70.png', 'variant');

        $deleted = (new DeleteMediaFromDisk($this->makeMedia('pic.png'), log: false))->execute();

        $this->assertFalse($deleted);
        Storage::disk('images_cache')->assertExists($picPrefix.'20_10_cover_70.png');
    }
}
