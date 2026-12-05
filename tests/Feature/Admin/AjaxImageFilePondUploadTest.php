<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\HpSlider;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The FilePond endpoint receives the field name in the route, not in the request body,
 * so the validation rules must be resolved from that route parameter. Otherwise every
 * upload silently falls back to the generic rules in AjaxBaseMediaController::getRules().
 *
 * HpSlider.image is the modal's FilePond field; Example.doc is the page's server-destination
 * upload, with the document rules of its docs disk.
 */
class AjaxImageFilePondUploadTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('images', ['url' => '/media/images']);
        Storage::fake('docs');

        $this->adminUser = AdminUser::factory()->create();
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
    }

    #[Test]
    public function it_stores_a_file_allowed_by_the_field_spec(): void
    {
        $response = $this->uploadToHpSliderImage(UploadedFile::fake()->image('photo.png', 10, 10));

        $response->assertOk();
        $response->assertJsonPath('status', 'OK');

        $fileName = $response->json('data.file_name');
        Storage::disk('images')->assertExists('hpsliders/'.$fileName);
    }

    #[Test]
    public function it_validates_the_uploaded_file_and_not_the_filepond_metadata_part(): void
    {
        // filepond-plugin-image-preview attaches a {"color":null} metadata object, which
        // FilePond posts as a form field named after the file input. Request::all() gives
        // that string precedence over the file, so validation must not read from there.
        $response = $this->uploadToHpSliderImage(
            UploadedFile::fake()->image('photo.png', 10, 10),
            '{"color":null}'
        );

        $response->assertOk();
        $response->assertJsonPath('status', 'OK');
        Storage::disk('images')->assertExists('hpsliders/'.$response->json('data.file_name'));
    }

    #[Test]
    public function it_rejects_a_file_type_the_field_spec_does_not_allow(): void
    {
        // A PDF passes the generic fallback rules but not HpSlider.image's own rules.
        $response = $this->uploadToHpSliderImage(
            UploadedFile::fake()->create('brochure.pdf', 10, 'application/pdf')
        );

        $response->assertStatus(422);
        $response->assertJsonPath('status', 'KO');
        $this->assertEmpty(Storage::disk('images')->files('hpsliders'));
    }

    #[Test]
    #[DataProvider('modernImageFormats')]
    public function it_accepts_modern_image_formats_for_the_hp_slider_image(string $format): void
    {
        $response = $this->uploadToHpSliderImage($this->encodedImage($format));

        $response->assertOk();
        $response->assertJsonPath('status', 'OK');
        Storage::disk('images')->assertExists('hpsliders/'.$response->json('data.file_name'));
    }

    #[Test]
    public function it_saves_the_hp_slider_form_after_filepond_upload(): void
    {
        $uploadResponse = $this->uploadToHpSliderImage($this->encodedImage('webp'));
        $uploadResponse->assertOk();

        $fileName = $uploadResponse->json('data.file_name');

        $this->actingAs($this->adminUser, 'admin')
            ->postJson(route('admin.crud.create', ['section' => 'hpsliders', 'model' => 'HpSlider']), ['title' => 'Homepage slide', 'image' => $fileName])
            ->assertOk();

        $this->assertSame($fileName, HpSlider::query()->sole()->image);
    }

    public static function modernImageFormats(): array
    {
        return ['webp' => ['webp'], 'avif' => ['avif']];
    }

    #[Test]
    public function it_stores_an_uploadifive_file_on_the_field_spec_disk_and_folder(): void
    {
        $path = config('eraCms.admin.option.path');

        $response = $this->actingAs($this->adminUser, 'admin')->post("/{$path}/api/uploadifiveSingle/Example?section=examples", [
            'key' => 'doc',
            'Filedata' => UploadedFile::fake()->create('brochure.pdf', 10, 'application/pdf'),
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', 'OK');

        Storage::disk('docs')->assertExists(
            'examples/'.$response->json('data.fullName')
        );
    }

    #[Test]
    public function uploadifive_returns_a_validation_error_when_no_file_is_posted(): void
    {
        $path = config('eraCms.admin.option.path');

        $this->actingAs($this->adminUser, 'admin')
            ->post("/{$path}/api/uploadifiveSingle/Example?section=examples", [
                'key' => 'doc',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'KO');
    }

    #[Test]
    public function uploadifive_rejects_an_unknown_field(): void
    {
        Storage::fake('media');
        $path = config('eraCms.admin.option.path');

        $this->actingAs($this->adminUser, 'admin')
            ->post("/{$path}/api/uploadifiveSingle/Example?section=examples", [
                'key' => 'unknown',
                'Filedata' => UploadedFile::fake()->create('brochure.pdf', 10, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'KO');

        Storage::disk('media')->assertDirectoryEmpty('/');
        Storage::disk('docs')->assertDirectoryEmpty('/');
    }

    #[Test]
    public function it_still_reads_the_field_spec_key_from_the_body_for_the_uploadifive_endpoint(): void
    {
        $path = config('eraCms.admin.option.path');

        $response = $this->actingAs($this->adminUser, 'admin')->post("/{$path}/api/uploadifiveSingle/Example?section=examples", [
            'key' => 'doc',
            'Filedata' => UploadedFile::fake()->image('photo.png', 10, 10),
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('status', 'KO');
    }

    #[Test]
    public function it_returns_a_validation_error_when_no_file_is_posted(): void
    {
        $path = config('eraCms.admin.option.path');

        $response = $this->actingAs($this->adminUser, 'admin')
            ->post("/{$path}/api/filePond/HpSlider/image?section=hpsliders");

        $response->assertStatus(422);
        $response->assertJsonPath('status', 'KO');
    }

    #[Test]
    public function it_does_not_serve_a_revert_endpoint(): void
    {
        $path = config('eraCms.admin.option.path');

        $this->actingAs($this->adminUser, 'admin')
            ->delete("/{$path}/api/filePond/HpSlider/image")
            ->assertMethodNotAllowed();
    }

    #[Test]
    public function it_applies_the_string_rules_to_a_media_filename_during_form_submit(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->adminUser, 'admin')
            ->postJson(route('admin.crud.create', ['section' => 'productvariants', 'model' => 'ProductVariant']), [
                'product_id' => $product->getKey(),
                'price' => 10,
                'image' => str_repeat('a', 300),
                'quantity' => 1,
                'quantity_step' => 1,
                'min_quantity' => 1,
                'available_for_order' => 1,
                'is_active' => 1,
                'is_default' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');

        $this->assertSame(0, ProductVariant::query()->count());
    }

    #[Test]
    public function it_does_not_revalidate_a_media_filename_during_form_submit(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->adminUser, 'admin')
            ->postJson(route('admin.crud.create', ['section' => 'productvariants', 'model' => 'ProductVariant']), [
                'product_id' => $product->getKey(),
                'price' => 10,
                'image' => 'already-uploaded.png',
                'quantity' => 1,
                'quantity_step' => 1,
                'min_quantity' => 1,
                'available_for_order' => 1,
                'is_active' => 1,
                'is_default' => 0,
            ])
            ->assertOk();

        $this->assertSame(1, ProductVariant::query()->count());
    }

    private function uploadToHpSliderImage(UploadedFile $file, ?string $metadata = null): TestResponse
    {
        $path = config('eraCms.admin.option.path');

        return $this->actingAs($this->adminUser, 'admin')->call(
            'POST',
            "/{$path}/api/filePond/HpSlider/image?section=hpsliders",
            $metadata === null ? [] : ['filePond' => $metadata],
            [],
            ['filePond' => $file],
        );
    }

    /**
     * A real encoded image, so the mimes rule guesses the extension from actual
     * file contents rather than from a declared mime type.
     */
    private function encodedImage(string $format): UploadedFile
    {
        $image = imagecreatetruecolor(10, 10);
        ob_start();
        try {
            match ($format) {
                'webp' => imagewebp($image),
                'avif' => imageavif($image),
                default => throw new InvalidArgumentException("Unsupported image format [{$format}]."),
            };

            return UploadedFile::fake()->createWithContent('slide.'.$format, (string) ob_get_contents());
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }
    }
}
