<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminFileManagerGridTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    #[Test]
    public function it_lists_the_selected_media_first(): void
    {
        $selected = Media::factory()->library()->create();
        $newer = Media::factory()->library()->create();

        $this->getJson($this->gridUrl((string) $selected->id))
            ->assertOk()
            ->assertJsonPath('data.0.id', $selected->id)
            ->assertJsonPath('data.1.id', $newer->id);
    }

    #[Test]
    public function a_non_numeric_id_matches_no_route_and_runs_no_media_query(): void
    {
        Media::factory()->library()->create();
        DB::enableQueryLog();

        $this->getJson($this->gridUrl('1) or sleep(1'))->assertRedirect(url_locale('/'));

        $this->assertSame(0, collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'media'))->count());
    }

    #[Test]
    public function it_exposes_the_filename_without_replacing_an_empty_editorial_title(): void
    {
        $media = Media::factory()->library()->create(['title' => '', 'file_name' => 'summer-photo.webp']);

        $this->getJson($this->gridUrl((string) $media->id))
            ->assertOk()
            ->assertJsonPath('data.0.title', '')
            ->assertJsonPath('data.0.file_name', 'summer-photo.webp');
    }

    #[Test]
    public function it_exposes_the_media_url_for_the_field_preview(): void
    {
        $media = Media::factory()->library()->create();

        $this->getJson($this->gridUrl((string) $media->id))
            ->assertOk()
            ->assertJsonPath('data.0.url', $media->url());
    }

    private function gridUrl(string $id): string
    {
        return '/'.config('eraCms.admin.option.path').'/api/file-manager/grid/'.rawurlencode($id);
    }
}
