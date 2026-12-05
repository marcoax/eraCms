<?php

namespace Tests\Feature\Admin;

use App\eraCms\Tools\ErrorCodes;
use App\Models\Media;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminFileManagerDeleteTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    #[Test]
    public function it_deletes_a_library_media_nobody_uses(): void
    {
        Storage::fake('media');
        $media = Media::factory()->library()->create(['collection_name' => 'images', 'disk' => 'media']);
        Storage::disk('media')->put('images/'.$media->file_name, 'x');

        $this->deleteJson($this->deleteUrl($media->id))
            ->assertOk()
            ->assertJson(['status' => 'OK']);

        $this->assertModelMissing($media);
        Storage::disk('media')->assertMissing('images/'.$media->file_name);
    }

    #[Test]
    public function it_deletes_a_library_media_when_its_file_is_already_missing(): void
    {
        Storage::fake('media');
        $media = Media::factory()->library()->create(['collection_name' => 'images', 'disk' => 'media']);

        Storage::disk('media')->assertMissing('images/'.$media->file_name);

        $this->deleteJson($this->deleteUrl($media->id))
            ->assertOk()
            ->assertJson(['status' => 'OK']);

        $this->assertModelMissing($media);
    }

    #[Test]
    public function it_refuses_to_delete_a_media_used_as_a_cover_image(): void
    {
        $media = Media::factory()->library()->create();
        News::factory()->create(['image_media_id' => $media->id]);

        $this->deleteJson($this->deleteUrl($media->id))
            ->assertUnprocessable()
            ->assertJsonFragment(['error_code' => (string) ErrorCodes::MediaInUse]);

        $this->assertModelExists($media);
    }

    #[Test]
    public function an_attached_media_is_not_the_file_managers_to_delete(): void
    {
        $media = Media::factory()->create();

        $this->deleteJson($this->deleteUrl($media->id))
            ->assertJsonFragment(['error_code' => (string) ErrorCodes::MediaNotFound]);

        $this->assertModelExists($media);
    }

    /**
     * The old GET call no longer matches a route, so it falls through to the site-wide `Route::fallback()`.
     */
    #[Test]
    public function it_no_longer_deletes_through_a_get_request(): void
    {
        $media = Media::factory()->library()->create();

        $this->getJson($this->deleteUrl($media->id))->assertRedirect();

        $this->assertModelExists($media);
    }

    private function deleteUrl(int $id): string
    {
        return '/'.config('eraCms.admin.option.path')."/api/file-manager/delete/{$id}";
    }
}
