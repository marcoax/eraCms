<?php

namespace Tests\Unit;

use App\eraCms\Tools\Media\ImageVariantRequest;
use App\eraCms\Tools\Media\InterventionImageTransformer;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InterventionImageTransformerTest extends TestCase
{
    private string $temporaryDirectory;

    private InterventionImageTransformer $transformer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryDirectory = storage_path('framework/testing/transformer-'.uniqid());
        File::makeDirectory($this->temporaryDirectory, 0755, true);

        $image = imagecreatetruecolor(80, 40);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));
        imagepng($image, $this->temporaryDirectory.'/source.png');
        imagedestroy($image);

        $this->transformer = new InterventionImageTransformer;
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryDirectory);

        parent::tearDown();
    }

    private function transform(array $legacyArgs): string
    {
        return $this->transformer->transform(
            $this->temporaryDirectory.'/source.png',
            ImageVariantRequest::fromLegacyArgs($legacyArgs)
        );
    }

    #[Test]
    public function it_covers_to_the_requested_size(): void
    {
        $bytes = $this->transform(['w' => 40, 'h' => 20, 'c' => 'cover', 'format' => 'jpg', 'q' => 80]);

        $this->assertSame([40, 20], array_slice(getimagesizefromstring($bytes), 0, 2));
        $this->assertSame('image/jpeg', getimagesizefromstring($bytes)['mime']);
    }

    #[Test]
    public function it_keeps_aspect_ratio_in_best_mode(): void
    {
        $bytes = $this->transform(['w' => 20, 'h' => 20, 'c' => 'best', 'format' => 'png']);

        $this->assertSame([20, 10], array_slice(getimagesizefromstring($bytes), 0, 2));
    }

    #[Test]
    public function it_derives_a_missing_dimension_from_the_source_ratio(): void
    {
        $bytes = $this->transform(['w' => 20, 'format' => 'png']);

        $this->assertSame([20, 10], array_slice(getimagesizefromstring($bytes), 0, 2));
    }

    #[Test]
    public function it_pads_contain_mode_with_transparency_for_png(): void
    {
        $bytes = $this->transform(['w' => 20, 'h' => 20, 'c' => 'contain', 'format' => 'png']);
        $image = imagecreatefromstring($bytes);
        $paddingAlpha = (imagecolorat($image, 10, 0) >> 24) & 0x7F;
        $contentAlpha = (imagecolorat($image, 10, 10) >> 24) & 0x7F;
        imagedestroy($image);

        $this->assertSame([20, 20], array_slice(getimagesizefromstring($bytes), 0, 2));
        $this->assertSame(127, $paddingAlpha);
        $this->assertSame(0, $contentAlpha);
    }

    #[Test]
    public function it_applies_greyscale(): void
    {
        $bytes = $this->transform(['w' => 20, 'h' => 10, 'format' => 'png', 'filter' => ['greyscale' => 1]]);
        $image = imagecreatefromstring($bytes);
        $pixel = imagecolorat($image, 0, 0);
        imagedestroy($image);

        $this->assertSame(($pixel >> 16) & 0xFF, ($pixel >> 8) & 0xFF);
        $this->assertSame(($pixel >> 8) & 0xFF, $pixel & 0xFF);
    }

    #[Test]
    public function it_applies_opacity(): void
    {
        $bytes = $this->transform(['w' => 20, 'h' => 10, 'format' => 'png', 'filter' => ['opacity' => 50]]);
        $image = imagecreatefromstring($bytes);
        $alpha = (imagecolorat($image, 0, 0) >> 24) & 0x7F;
        imagedestroy($image);

        $this->assertEqualsWithDelta(64, $alpha, 1);
    }

    #[Test]
    public function it_crops_from_the_requested_position(): void
    {
        $split = imagecreatetruecolor(40, 40);
        imagefilledrectangle($split, 0, 0, 39, 19, imagecolorallocate($split, 255, 255, 255));
        imagefilledrectangle($split, 0, 20, 39, 39, imagecolorallocate($split, 0, 0, 0));
        imagepng($split, $this->temporaryDirectory.'/split.png');
        imagedestroy($split);

        $bytes = $this->transformer->transform(
            $this->temporaryDirectory.'/split.png',
            ImageVariantRequest::fromLegacyArgs(['w' => 40, 'h' => 20, 'c' => 'cover', 'p' => 'top', 'format' => 'png'])
        );
        $image = imagecreatefromstring($bytes);
        $pixel = imagecolorat($image, 20, 10);
        imagedestroy($image);

        $this->assertSame(0xFFFFFF, $pixel & 0xFFFFFF);
    }

    #[Test]
    public function it_flattens_transparent_sources_onto_the_matte_for_jpeg(): void
    {
        $transparent = imagecreatetruecolor(80, 40);
        imagesavealpha($transparent, true);
        imagefill($transparent, 0, 0, imagecolorallocatealpha($transparent, 0, 0, 0, 127));
        imagepng($transparent, $this->temporaryDirectory.'/transparent.png');
        imagedestroy($transparent);

        $bytes = $this->transformer->transform(
            $this->temporaryDirectory.'/transparent.png',
            ImageVariantRequest::fromLegacyArgs(['w' => 20, 'h' => 20, 'c' => 'fill', 'format' => 'jpg', 'matte' => '#ff0000'])
        );
        $image = imagecreatefromstring($bytes);
        $pixel = imagecolorat($image, 10, 10);
        imagedestroy($image);

        $this->assertEqualsWithDelta(255, ($pixel >> 16) & 0xFF, 8);
        $this->assertEqualsWithDelta(0, ($pixel >> 8) & 0xFF, 8);
        $this->assertEqualsWithDelta(0, $pixel & 0xFF, 8);
    }
}
