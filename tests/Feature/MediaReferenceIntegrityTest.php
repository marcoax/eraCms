<?php

namespace Tests\Feature;

use App\Models\Example;
use App\Models\Media;
use App\Models\News;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaReferenceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function deleting_a_media_releases_the_news_that_pointed_at_it(): void
    {
        $media = Media::factory()->library()->create();
        $news = News::factory()->create(['image_media_id' => $media->id]);

        $media->delete();

        $news->refresh();

        $this->assertNull($news->image_media_id);
        $this->assertModelExists($news);
    }

    #[Test]
    public function a_news_cannot_point_at_a_media_that_does_not_exist(): void
    {
        $this->expectException(QueryException::class);

        News::factory()->create(['image_media_id' => 99999]);
    }

    #[Test]
    public function a_media_nobody_points_at_can_be_deleted(): void
    {
        $media = Media::factory()->library()->create();

        News::factory()->create(['image_media_id' => null]);

        $this->assertTrue($media->canBeDeleted());
    }

    #[Test]
    public function a_declared_reference_whose_table_is_not_migrated_yet_does_not_block_the_check(): void
    {
        Schema::drop('news');

        $unused = Media::factory()->library()->create();
        $cover = Media::factory()->library()->create();
        Example::factory()->create(['image_media_id' => $cover->id]);

        $this->assertTrue($unused->canBeDeleted());
        $this->assertFalse($cover->canBeDeleted());
    }

    #[Test]
    public function a_media_used_as_a_cover_image_cannot_be_deleted(): void
    {
        $media = Media::factory()->library()->create();

        News::factory()->create(['image_media_id' => $media->id]);

        $this->assertFalse($media->canBeDeleted());
    }

    #[Test]
    public function a_cover_image_reference_counts_from_any_declared_table(): void
    {
        $media = Media::factory()->library()->create();
        $example = Example::factory()->create();

        DB::table('example_translations')->insert([
            'example_id' => $example->id,
            'locale' => 'it',
            'image_media_id' => $media->id,
        ]);

        $this->assertFalse($media->canBeDeleted());
    }

    #[Test]
    public function every_table_that_can_reference_a_media_is_declared(): void
    {
        $declared = [];

        foreach (Media::COVER_IMAGE_REFERENCES as $table => $column) {
            $declared[] = $table.'.'.$column;
        }

        $found = [];

        foreach (Schema::getTables() as $table) {
            if (in_array($table['name'], ['media', 'media_translations'], true)) {
                continue;
            }

            foreach (Schema::getColumnListing($table['name']) as $column) {
                if (str_ends_with($column, '_media_id')) {
                    $found[] = $table['name'].'.'.$column;
                }
            }
        }

        sort($declared);
        sort($found);

        $this->assertSame(
            $declared,
            $found,
            'A table references a media without being declared in Media::COVER_IMAGE_REFERENCES, so deleting that media would not be refused.'
        );
    }
}
