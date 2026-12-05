<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AjaxUploadMediaTinyMceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('images');
        config()->set('eraCms.media.image', [
            'extensions' => ['png'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);
    }

    #[Test]
    public function upload_uses_the_image_media_policy(): void
    {
        $this->signInAdmin();

        $this->postUpload(UploadedFile::fake()->image('editor.jpg', 10, 10))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file')
            ->assertJsonPath('errors.file.0', 'The file must be a file of type: png.');

        $this->assertSame([], Storage::disk('images')->allFiles());
    }

    #[Test]
    public function multipart_upload_saves_an_allowed_image_and_returns_its_location(): void
    {
        $this->signInAdmin();

        $response = $this->postUpload(UploadedFile::fake()->image('editor.png', 10, 10))
            ->assertOk()
            ->assertJsonStructure(['location']);

        $files = Storage::disk('images')->allFiles('tinymce');
        $this->assertCount(1, $files);
        $response->assertExactJson(['location' => Storage::disk('images')->url($files[0])]);
        Storage::disk('images')->assertExists($files[0]);
    }

    #[Test]
    public function unauthenticated_multipart_ajax_upload_returns_401_without_storing_the_image(): void
    {
        $this->postUpload(UploadedFile::fake()->image('editor.png', 10, 10))
            ->assertUnauthorized();

        $this->assertSame([], Storage::disk('images')->allFiles());
    }

    private function signInAdmin(): void
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }

    private function postUpload(UploadedFile $file): TestResponse
    {
        $path = config('eraCms.admin.option.path');

        return $this->withSession(['_token' => 'editor-csrf'])->post("/{$path}/api/upload-media-tinymce", [
            'file' => $file,
            '_token' => 'editor-csrf',
        ], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-CSRF-TOKEN' => 'editor-csrf',
            'Accept' => 'application/json',
        ]);
    }
}
