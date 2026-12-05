<?php

namespace Tests\Unit;

use App\Models\ProductVariant;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductVariantFieldSpecTest extends TestCase
{
    #[Test]
    public function image_uses_the_default_media_upload_policy(): void
    {
        config()->set('eraCms.media.image', [
            'extensions' => ['png', 'webp'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);

        $this->assertSame([
            'image',
            'mimes:png,webp',
            'max:512',
            'dimensions:max_width=800,max_height=800',
        ], data_get((new ProductVariant)->getFieldSpec(), 'image.validation'));
    }
}
