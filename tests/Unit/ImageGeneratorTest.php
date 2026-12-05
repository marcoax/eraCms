<?php

namespace Tests\Unit;

use App\eraCms\Tools\Media\ImageCacheKey;
use App\eraCms\Tools\Media\ImageGenerator;
use App\eraCms\Tools\Media\ImageStorage;
use App\eraCms\Tools\Media\ImageTransformer;
use App\eraCms\Tools\Media\ImageVariantRequest;
use App\eraCms\Tools\Media\InterventionImageTransformer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ImageGeneratorTest extends TestCase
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

        $this->putPng('images/pic.png', 80, 40, [255, 0, 0]);
        $this->putPng('images/placeholder.png', 100, 100, [0, 0, 255]);
    }

    private function putPng(string $path, int $width, int $height, array $rgb): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
        ob_start();
        imagepng($image);
        Storage::disk('media')->put($path, ob_get_clean());
        imagedestroy($image);
    }

    private function generator(?ImageTransformer $transformer = null, int $sizeLimit = 3000): ImageGenerator
    {
        return new ImageGenerator($this->storage, $transformer ?? new InterventionImageTransformer, $sizeLimit);
    }

    /**
     * Expected v2 variant name, deriving the revision from the fake disk.
     */
    private function v2Name(string $src, array $legacyArgs, string $sourceRelativePath): string
    {
        $sourceDisk = Storage::disk('media');

        return ImageCacheKey::v2(
            $src,
            ImageVariantRequest::fromLegacyArgs($legacyArgs),
            $sourceDisk->lastModified($sourceRelativePath).'-'.$sourceDisk->size($sourceRelativePath),
        );
    }

    #[Test]
    public function it_generates_a_missing_variant_and_returns_its_public_url(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        $name = $this->v2Name('pic.png', $arguments, 'images/pic.png');

        $url = $this->generator()->url('pic.png', ImageVariantRequest::fromLegacyArgs($arguments));

        $this->assertSame('/media/images/cache/'.$name, $url);
        $bytes = Storage::disk('images_cache')->get($name);
        $this->assertSame([20, 10], array_slice(getimagesizefromstring($bytes), 0, 2));
    }

    #[Test]
    public function it_places_folder_variants_under_the_folder(): void
    {
        $this->putPng('images/gallery/pic.png', 80, 40, [255, 0, 0]);
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        $name = $this->v2Name('pic.png', $arguments, 'images/gallery/pic.png');

        $url = $this->generator()->url('pic.png', ImageVariantRequest::fromLegacyArgs($arguments), 'gallery');

        $this->assertSame('/media/images/cache/gallery/'.$name, $url);
        Storage::disk('images_cache')->assertExists('gallery/'.$name);
    }

    #[Test]
    public function it_never_transforms_on_a_cache_hit(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        $name = $this->v2Name('pic.png', $arguments, 'images/pic.png');
        Storage::disk('images_cache')->put($name, 'already-cached');

        $explodingTransformer = new class implements ImageTransformer
        {
            public function transform(string $sourcePath, ImageVariantRequest $request): string
            {
                throw new RuntimeException('transform must not run on a cache hit');
            }
        };

        $url = $this->generator($explodingTransformer)->url('pic.png', ImageVariantRequest::fromLegacyArgs($arguments));

        $this->assertSame('/media/images/cache/'.$name, $url);
        $this->assertSame('already-cached', Storage::disk('images_cache')->get($name));
    }

    #[Test]
    public function replacing_a_source_with_a_different_size_changes_the_url_at_the_same_modified_time(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        $request = ImageVariantRequest::fromLegacyArgs($arguments);
        $sourcePath = Storage::disk('media')->path('images/pic.png');
        $modifiedAt = 1_717_840_000;
        touch($sourcePath, $modifiedAt);

        $firstUrl = $this->generator()->url('pic.png', $request);
        $firstSize = filesize($sourcePath);

        $this->putPng('images/pic.png', 160, 80, [0, 255, 0]);
        touch($sourcePath, $modifiedAt);
        clearstatcache(true, $sourcePath);
        $secondSize = filesize($sourcePath);
        $secondUrl = $this->generator()->url('pic.png', $request);

        $this->assertNotSame($firstSize, $secondSize);
        $this->assertNotSame($firstUrl, $secondUrl);
    }

    #[Test]
    public function data_uri_embeds_the_generated_variant_and_stores_it(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];

        $dataUri = $this->generator()->dataUri('pic.png', ImageVariantRequest::fromLegacyArgs($arguments));
        $binary = base64_decode(substr($dataUri, strpos($dataUri, ',') + 1), true);

        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
        $this->assertSame([20, 10], array_slice(getimagesizefromstring($binary), 0, 2));
        Storage::disk('images_cache')->assertExists($this->v2Name('pic.png', $arguments, 'images/pic.png'));
    }

    #[Test]
    public function data_uri_reuses_cached_bytes_without_transforming(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        Storage::disk('images_cache')->put($this->v2Name('pic.png', $arguments, 'images/pic.png'), 'already-cached');

        $explodingTransformer = new class implements ImageTransformer
        {
            public function transform(string $sourcePath, ImageVariantRequest $request): string
            {
                throw new RuntimeException('transform must not run on a cache hit');
            }
        };

        $dataUri = $this->generator($explodingTransformer)->dataUri('pic.png', ImageVariantRequest::fromLegacyArgs($arguments));

        $this->assertSame('data:image/png;base64,'.base64_encode('already-cached'), $dataUri);
    }

    #[Test]
    public function generation_happens_while_holding_the_variant_lock(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        $name = $this->v2Name('pic.png', $arguments, 'images/pic.png');

        $lockProbe = new class implements ImageTransformer
        {
            public string $lockKey = '';

            public ?bool $lockWasBusy = null;

            public function transform(string $sourcePath, ImageVariantRequest $request): string
            {
                $probe = Cache::lock($this->lockKey, 10);
                $this->lockWasBusy = ! $probe->get();
                if (! $this->lockWasBusy) {
                    $probe->release();
                }

                return 'bytes';
            }
        };
        $lockProbe->lockKey = 'image-variant:'.$name;

        $this->generator($lockProbe)->url('pic.png', ImageVariantRequest::fromLegacyArgs($arguments));

        $this->assertTrue($lockProbe->lockWasBusy);
    }

    #[Test]
    public function a_waiting_request_reuses_the_variant_generated_by_the_lock_holder(): void
    {
        $arguments = ['w' => 20, 'h' => 10, 'format' => 'png'];
        $name = $this->v2Name('pic.png', $arguments, 'images/pic.png');

        // another request holds the lock (short ttl) and finishes its work
        Cache::lock('image-variant:'.$name, 1)->get();
        Storage::disk('images_cache')->put($name, 'generated-by-holder');

        $explodingTransformer = new class implements ImageTransformer
        {
            public function transform(string $sourcePath, ImageVariantRequest $request): string
            {
                throw new RuntimeException('the waiter must reuse the variant, not regenerate it');
            }
        };

        $url = $this->generator($explodingTransformer)->url('pic.png', ImageVariantRequest::fromLegacyArgs($arguments));

        $this->assertSame('/media/images/cache/'.$name, $url);
        $this->assertSame('generated-by-holder', Storage::disk('images_cache')->get($name));
    }

    #[Test]
    public function it_falls_back_to_the_placeholder_for_missing_or_oversized_sources(): void
    {
        $arguments = ['w' => 20, 'h' => 20, 'c' => 'fill', 'format' => 'png'];
        $request = ImageVariantRequest::fromLegacyArgs($arguments);

        $this->generator()->url('missing.png', $request);
        // a missing source is identified by the placeholder's revision
        $missingBytes = Storage::disk('images_cache')->get(
            $this->v2Name('missing.png', $arguments, 'images/placeholder.png')
        );

        $this->generator(sizeLimit: 50)->url('pic.png', $request);
        $oversizedBytes = Storage::disk('images_cache')->get($this->v2Name('pic.png', $arguments, 'images/pic.png'));

        foreach ([$missingBytes, $oversizedBytes] as $bytes) {
            $image = imagecreatefromstring($bytes);
            $pixel = imagecolorat($image, 10, 10);
            imagedestroy($image);

            $this->assertSame(0x0000FF, $pixel & 0xFFFFFF, 'expected the blue placeholder');
        }
    }

    #[Test]
    public function container_binding_uses_the_media_image_dimension_limit(): void
    {
        config()->set('eraCms.media.image.max_dimension', 50);
        $this->app->forgetInstance(ImageGenerator::class);

        $arguments = ['w' => 19, 'h' => 19, 'c' => 'fill', 'format' => 'png'];
        $request = ImageVariantRequest::fromLegacyArgs($arguments);

        $this->app->make(ImageGenerator::class)->url('pic.png', $request);

        $bytes = Storage::disk('images_cache')->get($this->v2Name('pic.png', $arguments, 'images/pic.png'));
        $image = imagecreatefromstring($bytes);
        $pixel = imagecolorat($image, 9, 9);
        imagedestroy($image);

        $this->assertSame(0x0000FF, $pixel & 0xFFFFFF, 'expected the blue placeholder');
    }
}
