<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AjaxFileManagerUploadTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    #[Test]
    public function upload_uses_the_mixed_media_policy(): void
    {
        Storage::fake('media');
        config()->set('eraCms.media.image.extensions', ['webp']);
        config()->set('eraCms.media.document.extensions', ['pdf']);

        $this->postJson($this->uploadUrl(), [
            'Filedata' => UploadedFile::fake()->image('legacy.jpg', 10, 10),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('Filedata');

        $this->assertEmpty(Storage::disk('media')->allFiles());
    }

    #[Test]
    public function upload_stores_the_file_and_creates_a_media_library_row(): void
    {
        Storage::fake('media');

        $this->postJson($this->uploadUrl(), [
            'Filedata' => UploadedFile::fake()->image('photo.png', 10, 10),
        ])
            ->assertOk()
            ->assertJson(['status' => 'OK', 'data' => 'images']);

        Storage::disk('media')->assertExists('images/photo.png');

        $media = Media::query()->latest('id')->first();

        $this->assertSame('photo.png', $media->file_name);
        $this->assertSame('png', $media->file_ext);
        $this->assertSame('images', $media->collection_name);
        $this->assertSame('media', $media->disk);

        // It belongs to no content: it is a Media Library row, not an Attached Media.
        $this->assertNull($media->model_id);
        $this->assertNull($media->model_type);
        $this->assertTrue(Media::query()->library()->whereKey($media->id)->exists());
    }

    #[Test]
    public function an_uploaded_file_shows_up_in_the_file_manager_grid(): void
    {
        Storage::fake('media');
        // The grid must degrade to the placeholder like production, and the
        // variant cache must not leak real files between runs.
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/placeholder.png', UploadedFile::fake()->image('placeholder.png', 10, 10)->get());

        $attached = Media::factory()->create();

        $this->postJson($this->uploadUrl(), [
            'Filedata' => UploadedFile::fake()->image('photo.png', 10, 10),
        ])->assertOk();

        Storage::disk('media')->assertExists('images/photo.png');

        $uploaded = Media::query()->latest('id')->first();

        $path = config('eraCms.admin.option.path');

        $this->getJson("/{$path}/api/file-manager/grid")
            ->assertOk()
            ->assertJsonFragment(['id' => $uploaded->id])
            ->assertJsonMissing(['id' => $attached->id]);
    }

    #[Test]
    public function a_failed_media_disk_write_returns_500_and_stores_no_media_row(): void
    {
        Exceptions::fake();
        Storage::shouldReceive('disk')->with('media')->andReturn($disk = \Mockery::mock(FilesystemAdapter::class));
        $disk->shouldReceive('exists')->andReturn(false);
        $disk->shouldReceive('putFileAs')->once()->andThrow(UnableToWriteFile::atLocation('images/photo.png'));

        $response = $this->postJson($this->uploadUrl(), [
            'Filedata' => UploadedFile::fake()->image('photo.png', 10, 10),
        ]);

        $response->assertServerError();
        Exceptions::assertReported(UnableToWriteFile::class);
        $this->assertDatabaseEmpty('media');
    }

    private function uploadUrl(): string
    {
        return '/'.config('eraCms.admin.option.path').'/api/filemanager/upload';
    }
}
