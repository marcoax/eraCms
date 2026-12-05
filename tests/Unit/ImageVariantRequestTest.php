<?php

namespace Tests\Unit;

use App\eraCms\Tools\Media\ImageFit;
use App\eraCms\Tools\Media\ImageVariantRequest;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImageVariantRequestTest extends TestCase
{
    #[Test]
    public function it_applies_config_defaults_for_missing_arguments(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs([]);

        $this->assertNull($request->width);
        $this->assertNull($request->height);
        $this->assertSame(ImageFit::Cover, $request->fit);
        $this->assertSame('center', $request->position);
        $this->assertSame('jpg', $request->format);
        $this->assertSame(70, $request->quality);
        $this->assertSame('#ffffff', $request->matte);
        $this->assertSame([], $request->filters);
    }

    #[Test]
    public function it_strips_units_from_dimensions(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs(['w' => '640px', 'h' => '480em']);

        $this->assertSame(640, $request->width);
        $this->assertSame(480, $request->height);
    }

    #[Test]
    public function it_keeps_a_missing_dimension_null_to_preserve_aspect_ratio(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs(['w' => 300]);

        $this->assertSame(300, $request->width);
        $this->assertNull($request->height);
    }

    #[Test]
    public function it_translates_every_known_fit_mode(): void
    {
        foreach (['cover' => ImageFit::Cover, 'best' => ImageFit::Best, 'contain' => ImageFit::Contain, 'fill' => ImageFit::Fill] as $legacy => $fit) {
            $this->assertSame($fit, ImageVariantRequest::fromLegacyArgs(['c' => $legacy])->fit);
        }
    }

    #[Test]
    public function it_falls_back_to_cover_for_unknown_fit_modes(): void
    {
        $this->assertSame(ImageFit::Cover, ImageVariantRequest::fromLegacyArgs(['c' => 'crop'])->fit);
    }

    #[Test]
    public function it_normalizes_explicit_arguments(): void
    {
        $request = ImageVariantRequest::fromLegacyArgs([
            'w' => 100,
            'h' => 50,
            'c' => 'contain',
            'p' => 'top-left',
            'format' => 'png',
            'q' => '85',
            'matte' => '#ff0000',
            'filter' => ['greyscale' => 1],
        ]);

        $this->assertSame(100, $request->width);
        $this->assertSame(50, $request->height);
        $this->assertSame(ImageFit::Contain, $request->fit);
        $this->assertSame('top-left', $request->position);
        $this->assertSame('png', $request->format);
        $this->assertSame(85, $request->quality);
        $this->assertSame('#ff0000', $request->matte);
        $this->assertSame(['greyscale' => 1], $request->filters);
    }
}
