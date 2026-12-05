<?php

namespace Tests\Unit;

use App\eraCms\Tools\Media\ImageCacheKey;
use App\eraCms\Tools\Media\ImageVariantRequest;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImageCacheKeyTest extends TestCase
{
    #[Test]
    public function variant_prefix_matches_the_names_the_key_generates(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs(['w' => 20]);
        $prefix = ImageCacheKey::variantPrefix('gallery/my photo.png');

        $this->assertStringStartsWith('my_photo_png_', $prefix);
        $this->assertStringEndsWith('_', $prefix);
        $this->assertStringStartsWith($prefix, ImageCacheKey::v2('gallery/my photo.png', $request, 1));
    }

    #[Test]
    public function distinct_source_identifiers_have_distinct_variant_prefixes_after_normalization(): void
    {
        $this->assertNotSame(
            ImageCacheKey::variantPrefix('my.photo.png'),
            ImageCacheKey::variantPrefix('my_photo.png')
        );
    }

    #[Test]
    public function v2_includes_every_output_affecting_option_and_the_source_revision(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs([
            'w' => 40, 'h' => 20, 'c' => 'cover', 'p' => 'top', 'format' => 'jpg', 'q' => 80, 'matte' => '#ff0000',
        ]);

        $this->assertSame(
            'source_png_3d089edfdf67_v2_40_20_cover_top_ff0000_80_1717840000-2048.jpg',
            ImageCacheKey::v2('source.png', $request, '1717840000-2048')
        );
    }

    #[Test]
    public function v2_uses_zero_for_missing_dimensions_and_applies_defaults(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs(['h' => 300]);

        $this->assertSame(
            'img_jpeg_1861b6857430_v2_0_300_cover_center_ffffff_70_123-456.jpg',
            ImageCacheKey::v2('img.jpeg', $request, '123-456')
        );
    }

    #[Test]
    public function v2_appends_the_filter_hash_before_the_revision_when_filters_are_present(): void
    {
        $filters = ['greyscale' => 1];
        $request = ImageVariantRequest::fromLegacyArgs(['w' => 20, 'h' => 10, 'format' => 'png', 'filter' => $filters]);
        $expected = 'source_png_3d089edfdf67_v2_20_10_cover_center_ffffff_70_'.substr(md5(json_encode($filters)), 0, 8).'_99-100.png';

        $this->assertSame($expected, ImageCacheKey::v2('source.png', $request, '99-100'));
    }
}
