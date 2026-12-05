<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The cropper posts the cropped canvas to /api/cropperMedia as a data URI. Invalid
 * payloads must answer with the KO envelope instead of bubbling up as a 500.
 */
class AjaxImageCropperUploadTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected AdminUser $adminUser;

    protected Example $example;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');

        $this->adminUser = AdminUser::factory()->create();
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->example = Example::factory()->create();
    }

    #[Test]
    public function it_stores_the_cropped_image_and_links_it_to_the_model(): void
    {
        $this->postCrop(['image' => $this->dataUri()])
            ->assertOk()
            ->assertJsonPath('status', 'OK')
            ->assertJsonPath('data', 'images');

        $media = $this->example->fresh()->media;

        $this->assertCount(1, $media);
        $this->assertSame('jpg', $media->first()->file_ext);
        Storage::disk('media')->assertExists('images/'.$media->first()->file_name);
    }

    #[Test]
    public function it_returns_an_error_when_the_image_is_not_a_data_uri(): void
    {
        $this->postCrop(['image' => 'not-a-data-uri'])
            ->assertStatus(422)
            ->assertJsonPath('status', 'KO');

        $this->assertCount(0, $this->example->fresh()->media);
    }

    #[Test]
    public function it_does_not_report_storage_failures_as_invalid_images(): void
    {
        Storage::forgetDisk('media');
        config()->set('filesystems.disks.media.driver', 'unsupported');

        $this->postCrop(['image' => $this->dataUri()])
            ->assertInternalServerError();

        $this->assertCount(0, $this->example->fresh()->media);
    }

    #[Test]
    public function it_returns_not_found_when_the_record_does_not_exist(): void
    {
        $this->postCrop(['image' => $this->dataUri()], $this->example->id + 999)
            ->assertNotFound();

        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    #[Test]
    public function it_returns_a_validation_error_when_the_image_is_missing(): void
    {
        $this->postCrop([])->assertStatus(422);

        $this->assertCount(0, $this->example->fresh()->media);
    }

    #[Test]
    public function it_returns_not_found_when_the_section_does_not_show_the_cropper(): void
    {
        config()->set('eraCms.admin.list.section.examples.showMediaCropper', false);

        $this->postCrop(['image' => $this->dataUri()])
            ->assertNotFound();

        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    private function dataUri(): string
    {
        $image = imagecreatetruecolor(10, 10);
        ob_start();
        imagepng($image);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postCrop(array $payload, ?int $id = null): TestResponse
    {
        $path = config('eraCms.admin.option.path');
        $id ??= $this->example->id;

        return $this->actingAs($this->adminUser, 'admin')
            ->postJson("/{$path}/api/cropperMedia/examples/{$id}", array_merge(['filename' => 'photo.png'], $payload));
    }
}
