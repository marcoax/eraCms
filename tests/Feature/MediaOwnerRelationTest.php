<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaOwnerRelationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_attached_media_loaded_on_its_own_resolves_to_its_owner(): void
    {
        $news = News::factory()->create();
        $media = Media::factory()->create([
            'model_id' => $news->id,
            'model_type' => News::class,
        ]);

        $owner = Media::findOrFail($media->id)->owner;

        $this->assertInstanceOf(News::class, $owner);
        $this->assertSame($news->id, $owner->id);
    }

    #[Test]
    public function an_eager_loaded_owner_is_stored_under_the_relation_name(): void
    {
        $news = News::factory()->create();
        Media::factory()->create([
            'model_id' => $news->id,
            'model_type' => News::class,
        ]);

        $media = Media::query()->with('owner')->firstOrFail();

        $this->assertTrue($media->relationLoaded('owner'));
        $this->assertSame($news->id, $media->owner->id);
    }

    #[Test]
    public function a_library_media_has_no_owner(): void
    {
        $media = Media::factory()->library()->create();

        $this->assertNull(Media::findOrFail($media->id)->owner);
    }

    #[Test]
    public function the_chaperone_injects_the_owner_when_the_media_is_loaded_from_the_content(): void
    {
        $news = News::factory()->create();
        Media::factory()->create([
            'model_id' => $news->id,
            'model_type' => News::class,
        ]);

        $media = $news->media()->get()->first();

        $this->assertTrue($media->relationLoaded('owner'));
        $this->assertSame($news->id, $media->owner->id);
    }
}
