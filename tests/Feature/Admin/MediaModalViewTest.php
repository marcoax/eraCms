<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminForm;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Tools\ValueObject\DataCropper;
use App\eraCms\Tools\ValueObject\Form\ImageCropperObject;
use App\eraCms\Tools\ValueObject\Form\MediaDocUploadObject;
use App\eraCms\Tools\ValueObject\Form\MediaUploadObject;
use App\Models\Media;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MediaModalViewTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function media_cropper_accepts_and_lists_the_configured_image_formats(): void
    {
        config()->set('eraCms.media.image.extensions', ['webp']);

        $html = view('admin.helper.form_mediacropper', [
            'article' => Product::factory()->create(),
            'cropperConfig' => collect(),
            'sectionConfig' => AdminSectionConfig::fromArray(['showMediaCategory' => 0]),
        ])->render();

        $this->assertStringContainsString('accept="image/webp"', $html);
        $this->assertSame(['webp'], $this->uploadTexts($html, 'data-texts')['extensions']);
    }

    #[Test]
    public function cropper_fields_keep_their_hint_next_to_the_label(): void
    {
        $form = new AdminForm;
        $form->model = Product::factory()->make(['image' => '']);
        $field = new ImageCropperObject(hint: 'Crop to 400 by 400 pixels')->cropper(new DataCropper);

        $html = $form->renderField($field->toArray(), 'image', '');

        $this->assertStringContainsString('tip-title="Crop to 400 by 400 pixels"', $html);
        $this->assertSame('', $this->uploadTexts($html, 'data-texts')['hint']);
    }

    #[Test]
    public function upload_fields_show_their_hint_only_in_the_dropzone(): void
    {
        $form = new AdminForm;
        $form->model = Product::factory()->make(['image' => '']);
        $field = new MediaUploadObject(hint: 'Use a square photo');

        $html = $form->renderField($field->toArray(), 'image', '');

        $this->assertSame('Use a square photo', $this->uploadTexts($html, 'data-texts')['hint']);
        $this->assertStringNotContainsString('<base-pop-over', $html);
    }

    #[Test]
    public function mixed_uploads_list_the_configured_image_and_document_formats(): void
    {
        config()->set('eraCms.media.image.extensions', ['webp']);
        config()->set('eraCms.media.document.extensions', ['pdf', 'doc']);

        $product = Product::factory()->create();
        $fileManagerHtml = view('admin.helper.filemanager', [
            'article' => $product,
            'sectionConfig' => AdminSectionConfig::fromArray(['showMediaCategory' => 0]),
        ])->render();
        $mediaTabHtml = view('admin.helper.form_media_upload', [
            'article' => $product,
            'sectionConfig' => AdminSectionConfig::fromArray(['showMediaCategory' => 0]),
        ])->render();

        $this->assertStringContainsString('<file-manager-modal', $fileManagerHtml);
        $this->assertSame(['webp', 'pdf', 'doc'], $this->uploadTexts($fileManagerHtml, ':upload-texts')['extensions']);
        $this->assertSame(['webp', 'pdf', 'doc'], $this->uploadTexts($mediaTabHtml, 'data-texts')['extensions']);
        $this->assertSame('Take or add photos', $this->uploadTexts($mediaTabHtml, 'data-texts')['photo']);
    }

    /**
     * @return array<string, mixed>
     */
    private function uploadTexts(string $html, string $attribute): array
    {
        $this->assertMatchesRegularExpression("/{$attribute}='[^']+'/", $html);
        preg_match("/{$attribute}='([^']+)'/", $html, $match);

        return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
    }

    #[Test]
    public function media_tab_upload_carries_the_record_association_for_filepond(): void
    {
        $product = Product::factory()->create();

        $html = view('admin.helper.form_media_upload', [
            'article' => $product,
            'sectionConfig' => AdminSectionConfig::fromArray(['showMediaCategory' => 0], 'products'),
        ])->render();

        $this->assertStringContainsString('data-admin-media-upload', $html);
        $this->assertStringContainsString('data-section="products"', $html);
        $this->assertStringContainsString('data-record-id="'.$product->id.'"', $html);
        $this->assertStringNotContainsString('uploadifive', $html);
    }

    #[Test]
    public function media_modal_derives_its_model_from_the_configuration_without_a_model_prop(): void
    {
        $html = view('admin.helper.media_images', [
            'sectionConfig' => AdminSectionConfig::fromArray(['showMediaImages' => 0]),
            'article' => Product::factory()->create(),
        ])->render();

        $this->assertStringContainsString('<the-modal-view', $html);
        $this->assertStringContainsString('"model":"Media"', html_entity_decode($html));
        $this->assertStringContainsString(':reload-page="false"', $html);
        $this->assertStringNotContainsString(':model=', $html);
    }

    #[Test]
    public function image_gallery_renders_a_modal_edit_button_instead_of_the_legacy_edit_link(): void
    {
        $product = Product::factory()->create();
        $media = new Media;
        $media->forceFill([
            'model_type' => Product::class,
            'model_id' => $product->id,
            'media_category_id' => 0,
            'collection_name' => 'images',
            'file_name' => 'pic.png',
            'title' => 'My Pic',
            'sort' => 1,
            'disk' => 'media',
        ])->save();

        $html = view('admin.helper.media_images', [
            'sectionConfig' => AdminSectionConfig::fromArray(['showMediaImages' => 1], 'products'),
            'article' => $product,
        ])->render();

        $this->assertStringContainsString('<modal-edit-button', $html);
        $this->assertStringContainsString("item-id=\"{$media->id}\"", $html);
        $this->assertStringContainsString("box_media_{$media->id}", $html);
        // legacy jQuery ".load() into #modal-media" flow must be gone
        $this->assertStringNotContainsString("modal-content').load(", $html);
        $this->assertStringNotContainsString('data-target="#modal-media"', $html);
    }

    #[Test]
    #[TestWith(['Img', ['mimes:webp', 'max:128'], ['webp'], 'image/webp', 'Take or add photos'])]
    #[TestWith(['Img', ['mimes:avif'], ['avif'], 'image/avif', 'Take or add photos'])]
    #[TestWith(['Doc', ['required', 'mimes:pdf'], ['pdf'], 'application/pdf', ''])]
    #[TestWith(['Doc', ['max:128'], ['pdf', 'png'], 'application/pdf,image/png', 'Take or add photos'])]
    public function single_upload_dropzones_use_the_fields_validation_formats(string $mediaType, array $validation, array $extensions, string $accept, string $photo): void
    {
        config()->set('eraCms.media.document.extensions', ['pdf', 'png']);
        $form = new AdminForm;
        $form->model = Product::factory()->make(['doc' => '']);
        $field = new MediaUploadObject(mediaType: $mediaType, validation: $validation);

        $html = $form->renderField($field->toArray(), 'doc', '');

        $texts = $this->uploadTexts($html, 'data-texts');
        $this->assertSame($extensions, $texts['extensions']);
        $this->assertSame($photo, $texts['photo']);
        $this->assertStringContainsString('accept="'.$accept.'"', $html);
        $this->assertSame($validation, $field->validation);
    }

    #[Test]
    #[TestWith(['.pdf', 'application/pdf,application/acrobat,application/nappdf,application/x-pdf,image/pdf', true])]
    #[TestWith(['.pdf', 'application/pdf,application/acrobat,application/nappdf,application/x-pdf,image/pdf', false])]
    #[TestWith([' application/pdf, image/* ', 'application/pdf,image/*', false])]
    public function single_upload_fields_preserve_their_accepted_types(string $accept, string $expectedAccept, bool $uploadifive): void
    {
        $form = new AdminForm;
        $form->model = Product::factory()->make(['doc' => '']);
        $field = new MediaDocUploadObject(accept: $accept, uploadifive: $uploadifive);

        $html = $form->renderField($field->toArray(), 'doc', '');

        $this->assertStringContainsString('accept="'.$expectedAccept.'"', $html);
    }

    #[Test]
    public function saved_image_tile_and_eye_share_medium_while_the_thumbnail_keeps_its_folder(): void
    {
        Storage::fake('media');
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/products/photo.png', UploadedFile::fake()->image('photo.png', 80, 40)->get());
        $form = new AdminForm;
        $form->model = Product::factory()->create(['image' => 'photo.png']);
        $field = new MediaUploadObject(folder: 'products');

        $html = $form->renderField($field->toArray(), 'image', 'photo.png');

        $previewUrl = era_image_url('photo.png', config('eraCms.image.medium'), 'products');
        $this->assertSame(2, substr_count($html, 'src="'.$previewUrl.'"'));
        $this->assertStringContainsString('thumbnail="'.era_image_url('photo.png', config('eraCms.image.admin'), 'products').'"', $html);
        $this->assertStringContainsString('/products/', $previewUrl);
    }

    #[Test]
    public function document_fields_upload_at_once_and_image_fields_post_with_the_form(): void
    {
        config()->set('eraCms.media.document.extensions', ['pdf', 'doc']);
        $product = Product::factory()->create(['doc' => 'manual.pdf', 'image' => '']);
        $form = new AdminForm;
        $form->model = $product;
        $fields = $product->getFieldSpec();

        $doc = $form->renderField($fields['doc'], 'doc', $product->doc);
        $image = $form->renderField($fields['image'], 'image', $product->image);

        $this->assertStringContainsString('data-destination="server"', $doc);
        $this->assertStringContainsString('<input name="doc" type="hidden" value="manual.pdf"', $doc);
        $this->assertSame(['pdf', 'doc'], $this->uploadTexts($doc, 'data-texts')['extensions']);
        $this->assertSame('', $this->uploadTexts($doc, 'data-texts')['photo']);
        $this->assertStringContainsString("id=\"box_doc_{$product->id}\"", $doc);
        $this->assertStringContainsString("id=\"delete-doc-{$product->id}\"", $doc);

        $this->assertStringContainsString('data-destination="form"', $image);
        $this->assertStringNotContainsString('name="image"', $image);
        $this->assertNotSame('', $this->uploadTexts($image, 'data-texts')['photo']);
        $this->assertStringNotContainsString('box_image_', $image);
    }
}
