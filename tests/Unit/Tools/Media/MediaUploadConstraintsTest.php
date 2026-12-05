<?php

namespace Tests\Unit\Tools\Media;

use App\eraCms\Tools\Media\MediaUploadConstraints;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaUploadConstraintsTest extends TestCase
{
    #[Test]
    public function image_policy_builds_validation_rules_from_configuration(): void
    {
        config()->set('eraCms.media.image', [
            'extensions' => ['png', 'webp'],
            'max_kilobytes' => 1024,
            'max_dimension' => 1500,
        ]);

        $this->assertSame([
            'image',
            'mimes:png,webp',
            'max:1024',
            'dimensions:max_width=1500,max_height=1500',
        ], MediaUploadConstraints::images()->validationRules());
    }

    #[Test]
    public function default_image_policy_uses_the_eracms_formats_and_limits(): void
    {
        $this->assertSame([
            'image',
            'mimes:jpeg,png,jpg,gif,webp',
            'max:2048',
            'dimensions:max_width=3000,max_height=3000',
        ], MediaUploadConstraints::images()->validationRules());
    }

    #[Test]
    public function image_policy_adds_field_specific_extensions_to_the_global_formats(): void
    {
        $this->assertSame([
            'image',
            'mimes:jpeg,png,jpg,gif,webp,avif',
            'max:2048',
            'dimensions:max_width=3000,max_height=3000',
        ], MediaUploadConstraints::images(additionalExtensions: ['avif'])->validationRules());
    }

    #[Test]
    public function avatar_policy_inherits_image_formats_and_uses_avatar_limits(): void
    {
        config()->set('eraCms.media.image.extensions', ['png', 'webp']);
        config()->set('eraCms.media.avatar', [
            'max_kilobytes' => 500,
            'max_dimension' => 1000,
        ]);

        $this->assertSame([
            'image',
            'mimes:png,webp',
            'max:500',
            'dimensions:max_width=1000,max_height=1000',
        ], MediaUploadConstraints::avatar()->validationRules());
    }

    #[Test]
    public function document_policy_builds_validation_rules_from_the_eracms_configuration(): void
    {
        $this->assertSame([
            'mimes:pdf,zip,doc',
            'max:2048',
        ], MediaUploadConstraints::documents()->validationRules());
    }

    #[Test]
    public function mixed_policy_combines_image_and_document_formats(): void
    {
        $this->assertSame([
            'mimes:jpeg,png,jpg,gif,webp,pdf,zip,doc',
            'max:2048',
        ], MediaUploadConstraints::mixed()->validationRules());
    }

    #[Test]
    public function image_policy_builds_the_browser_accept_value_from_its_formats(): void
    {
        $this->assertSame(
            'image/jpeg,image/png,image/gif,image/webp,image/avif',
            MediaUploadConstraints::images(additionalExtensions: ['avif'])->accept(),
        );
    }

    #[Test]
    public function policy_rejects_an_unknown_media_extension(): void
    {
        config()->set('eraCms.media.image.extensions', ['png', 'unknown-format']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown media extension [unknown-format].');

        MediaUploadConstraints::images();
    }

    #[Test]
    public function policy_rejects_an_exe_media_extension(): void
    {
        config()->set('eraCms.media.document.extensions', ['pdf', 'exe']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported media extension [exe].');

        MediaUploadConstraints::documents();
    }

    #[Test]
    public function policy_rejects_a_non_positive_upload_limit(): void
    {
        config()->set('eraCms.media.image.max_kilobytes', 0);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Media max kilobytes must be a positive integer.');

        MediaUploadConstraints::images();
    }

    #[Test]
    public function policy_rejects_an_empty_extension_list(): void
    {
        config()->set('eraCms.media.document.extensions', []);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Media extensions must not be empty.');

        MediaUploadConstraints::documents();
    }

    #[Test]
    public function image_policy_rejects_a_non_positive_dimension_limit(): void
    {
        config()->set('eraCms.media.image.max_dimension', 0);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Image max dimension must be a positive integer.');

        MediaUploadConstraints::images();
    }
}
