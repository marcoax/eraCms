<?php

namespace Tests\Unit\Tools;

use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\Models\HpSlider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaFileUploadObjectTest extends TestCase
{
    #[Test]
    public function it_uses_image_policy_accept_value(): void
    {

        config()->set('eraCms.media.image', [
            'extensions' => ['png'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);

        $field = new MediaFileUploadObject;

        $this->assertSame('image/png', $field->accept);
    }

    #[Test]
    public function it_uses_document_policy_accept_value(): void
    {
        config()->set('eraCms.media.document', [
            'extensions' => ['pdf'],
            'max_kilobytes' => 512,
        ]);

        $field = new MediaFileUploadObject(mediaType: MediaType::Doc->value);

        $this->assertSame('application/pdf', $field->accept);
    }

    #[Test]
    public function it_uses_image_policy_validation_configuration(): void
    {

        config()->set('eraCms.media.image', [
            'extensions' => ['png'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);

        $field = new MediaFileUploadObject;

        $this->assertSame([
            'image',
            'mimes:png',
            'max:512',
            'dimensions:max_width=800,max_height=800',
        ], $field->validation);
    }

    #[Test]
    public function it_preserves_custom_validation(): void
    {
        $customValidation = ['required', 'mimes:png'];

        $field = new MediaFileUploadObject(validation: $customValidation);
        $this->assertSame($customValidation, $field->validation);
    }

    #[Test]
    public function it_keeps_the_hint_the_field_declares(): void
    {
        $field = new MediaFileUploadObject(hint: 'Only webp here');
        $this->assertSame('Only webp here', $field->hint);
    }

    #[Test]
    public function it_offers_the_phone_photo_button_only_when_the_field_accepts_images(): void
    {
        config()->set('eraCms.media.image.extensions', ['webp']);
        config()->set('eraCms.media.document.extensions', ['pdf', 'doc']);

        $imageField = new MediaFileUploadObject;
        $documentField = new MediaFileUploadObject(mediaType: MediaType::Doc->value);

        $this->assertSame(['webp'], $imageField->uploadTexts['extensions']);
        $this->assertSame('Take or add photos', $imageField->uploadTexts['photo']);
        $this->assertSame(['pdf', 'doc'], $documentField->uploadTexts['extensions']);
        $this->assertSame('', $documentField->uploadTexts['photo']);
    }

    #[Test]
    public function the_hp_slider_image_validation_uses_the_policy_with_avif(): void
    {

        config()->set('eraCms.media.image', [
            'extensions' => ['png'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);

        $validation = data_get((new HpSlider)->getFieldSpec(), 'image.validation');

        $this->assertSame([
            'image',
            'mimes:png,avif',
            'max:512',
            'dimensions:max_width=800,max_height=800',
        ], $validation);
    }

    #[Test]
    public function the_hp_slider_image_accept_uses_the_policy_with_avif(): void
    {
        config()->set('eraCms.media.image.extensions', ['png']);

        $accept = data_get((new HpSlider)->getFieldSpec(), 'image.accept');

        $this->assertSame('image/png,image/avif', $accept);
    }

    #[Test]
    public function the_hp_slider_image_dropzone_lists_avif_with_the_policy_formats(): void
    {
        config()->set('eraCms.media.image.extensions', ['png']);

        $extensions = data_get((new HpSlider)->getFieldSpec(), 'image.uploadTexts.extensions');

        $this->assertSame(['png', 'avif'], $extensions);
    }
}
