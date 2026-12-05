<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\eraCms\Tools\PasswordRules;
use App\eraCms\Tools\ValueObject\DataCropper;
use App\eraCms\Tools\ValueObject\Form\ImageCropperObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaFileUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\eraCms\Tools\ValueObject\Form\PasswordObject;
use App\eraCms\Tools\ValueObject\Form\VueObject;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FormObjectComponentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function its_possible_add_image_upload_object()
    {

        $testArray = [
            'type' => 'media',
            'required' => false,
            'hidden' => 0,
            'lang' => '',
            'display' => 1,
            'label' => 'Image',
            'mediaType' => MediaType::Image->value,
            'disk' => 'images',
            'folder' => 'articles',
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'validation' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'accept' => 'image/jpeg,image/png,image/gif,image/webp',
            'uploadTexts' => admin_upload_texts(MediaUploadConstraints::images()),
        ];

        $inputObject = new MediaUploadObject(folder: 'articles');

        $this->assertEquals($testArray, $inputObject->toArray());
    }

    #[Test]
    public function media_upload_object_uses_image_policy_configuration(): void
    {

        config()->set('eraCms.media.image', [
            'extensions' => ['png'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);

        $inputObject = new MediaUploadObject(folder: 'articles');

        $this->assertSame([
            'image',
            'mimes:png',
            'max:512',
            'dimensions:max_width=800,max_height=800',
        ], $inputObject->validation);
        $this->assertSame(['png'], $inputObject->uploadTexts['extensions']);
        $this->assertSame('image/png', $inputObject->accept);

    }

    #[Test]
    public function media_upload_object_normalizes_an_explicit_null_folder(): void
    {
        $inputObject = new MediaUploadObject(folder: null);

        $this->assertSame('', $inputObject->folder);
    }

    #[Test]
    public function media_upload_object_uses_doc_policy_configuration(): void
    {

        config()->set('eraCms.media.document', [
            'extensions' => ['pdf'],
            'max_kilobytes' => 512,
        ]);

        $inputObject = new MediaDocUploadObject;

        $this->assertSame([
            'mimes:pdf',
            'max:512',
        ], $inputObject->validation);
        $this->assertSame(['pdf'], $inputObject->uploadTexts['extensions']);
        $this->assertSame('', $inputObject->uploadTexts['photo']);
        $this->assertSame('application/pdf', $inputObject->accept);

    }

    #[Test]
    public function media_upload_object_shows_its_own_hint_in_the_dropzone(): void
    {
        $inputObject = new MediaDocUploadObject(hint: 'One signed copy');

        $this->assertSame('One signed copy', $inputObject->uploadTexts['hint']);
    }

    #[Test]
    public function media_doc_upload_object_preserves_custom_validation(): void
    {
        $customValidation = ['required', 'mimes:pdf'];

        $inputObject = new MediaDocUploadObject(validation: $customValidation);

        $this->assertSame($customValidation, $inputObject->validation);
    }

    #[Test]
    public function media_doc_upload_object_forces_the_document_media_type_and_disk(): void
    {
        $inputObject = new MediaDocUploadObject;

        $this->assertSame(MediaType::Doc->value, $inputObject->mediaType);
        $this->assertSame('docs', $inputObject->disk);
        $this->assertSame(trans('admin.label.doc'), $inputObject->label);
        $this->assertTrue($inputObject->uploadifive);
        $this->assertFalse((new MediaDocUploadObject(uploadifive: false))->uploadifive);
    }

    #[Test]
    public function its_possible_set_accept_extension_to_file_upload_object(): void
    {

        $testArray = [
            'type' => 'media',
            'required' => false,
            'hidden' => 0,
            'lang' => '',
            'display' => 1,
            'label' => 'Document',
            'mediaType' => MediaType::Doc->value,
            'disk' => 'docs',
            'folder' => '',
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'uploadifive' => true,
            'validation' => ['mimes:pdf,zip,doc', 'max:2048'],
            'accept' => '.pdf',
            'uploadTexts' => admin_upload_texts(MediaUploadConstraints::documents()),
        ];

        $inputObject = new MediaDocUploadObject(accept: '.pdf');

        $this->assertEquals($testArray, $inputObject->toArray());
    }

    #[Test]
    public function its_possible_add_file_upload_object(): void
    {

        $testArray = FormObjectData::FileUpload();

        $inputObject = new MediaFileUploadObject(mediaType: MediaType::Image->value, folder: 'company');

        $this->assertEquals($testArray, $inputObject->toArray());
    }

    #[Test]
    public function image_cropper_passes_custom_settings_to_client_config(): void
    {
        $cropper = new DataCropper(['ratio' => 1.5, 'width' => 600, 'height' => 400, 'fill' => '#123456', 'extension' => 'png']);
        $testArray = [
            'type' => 'media',
            'required' => false,
            'hidden' => 0,
            'lang' => '',
            'display' => 1,
            'label' => 'Image',
            'mediaType' => MediaType::Image->value,
            'disk' => '',
            'folder' => '',
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'validation' => [],
            'accept' => 'image/jpeg,image/png,image/gif,image/webp',
            'uploadTexts' => admin_upload_texts(MediaUploadConstraints::images()),
            'cropper' => $cropper,
            'config' => [
                'cropper' => ['aspectRatio' => 1.5, 'viewMode' => 0, 'dragMode' => 'move'],
                'canvas' => [
                    'fillColor' => '#123456',
                    'extension' => 'png',
                    'width' => 600,
                    'height' => 400,
                    'imageSmoothingEnabled' => true,
                    'imageSmoothingQuality' => 'high',
                ],
            ],
        ];

        $inputObject = (new ImageCropperObject(label: 'Image'))->cropper($cropper);

        $this->assertEquals($testArray, $inputObject->toArray());
    }

    #[Test]
    public function its_possible_add_password_component()
    {

        $testArray = [
            'type' => FormInputType::value(FormInputType::PASSWORD),
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.password'),
            'placeholder' => trans('admin.label.password'),
            'display' => 1,
            'extraMsg' => PasswordRules::message(),
            'hint' => '',
            'default_value' => '',
            'validation' => PasswordRules::optional(),
            'show_confirm' => false,
            'is_full_component' => true,
            'label_confirmation' => trans('admin.label.password_confirmation'),
            'template' => 'password',
        ];

        $inputObject = new PasswordObject;

        $this->assertEquals($testArray, $inputObject->toArray());
    }

    #[Test]
    public function its_possible_add_vue_component()
    {

        $testArray = FormObjectData::Vue([
            'componentName' => 'clearable-input-component',
            'cssClassElement' => 'col-span-12 md:col-span-4',
        ]);

        $inputObject = new VueObject(
            componentName: 'clearable-input-component',
            cssClassElement: 'col-span-12 md:col-span-4'
        );

        $this->assertEquals($testArray, $inputObject->toArray());

    }
}
