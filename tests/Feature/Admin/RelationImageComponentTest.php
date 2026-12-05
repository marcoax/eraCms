<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Helpers\AdminFormResolverComponentTrait;
use App\Models\Course;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RelationImageComponentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_selected_image_is_first_and_keeps_its_submitted_value(): void
    {
        $bravo = Course::factory()->create(['title' => 'Bravo', 'image' => 'bravo.jpg']);
        $alpha = Course::factory()->create(['title' => 'Alpha', 'image' => 'alpha.jpg']);
        $charlie = Course::factory()->create(['title' => 'Charlie', 'image' => 'charlie.jpg']);

        $markup = $this->renderer()->renderImageRelation('course_id', $charlie->id);

        $this->assertStringContainsString('name="course_id"', $markup);
        $this->assertStringContainsString('value="'.$charlie->id.'"', $markup);
        $this->assertSame(
            [(string) $charlie->id, (string) $alpha->id, (string) $bravo->id],
            $this->renderedImageIds($markup)
        );
    }

    #[Test]
    public function field_attributes_and_titles_are_escaped(): void
    {
        Course::factory()->create([
            'title' => '<script>alert(1)</script>',
            'link' => 'course"identifier',
            'image' => 'course.jpg',
        ]);

        $markup = $this->renderer()->renderImageRelation('course"_id', 'course"identifier', 'link');

        $this->assertStringNotContainsString('<script>', $markup);
        $this->assertStringContainsString('name="course&quot;_id"', $markup);
        $this->assertStringContainsString('id="course&quot;_id"', $markup);
        $this->assertStringContainsString('value="course&quot;identifier"', $markup);
        $this->assertStringContainsString('data-image-relation="course&quot;_id"', $markup);
        $this->assertStringContainsString('data-image-id="course&quot;identifier"', $markup);
        $this->assertStringContainsString('alt="&lt;script&gt;alert(1)&lt;/script&gt;"', $markup);
    }

    #[Test]
    public function query_count_does_not_grow_with_the_number_of_images(): void
    {
        Course::factory()->create(['title' => 'Alpha']);

        $oneImageQueryCount = $this->renderQueryCount();

        Course::factory()->count(3)->create();

        $fourImageQueryCount = $this->renderQueryCount();

        $this->assertSame($oneImageQueryCount, $fourImageQueryCount);
    }

    #[Test]
    public function ordinary_data_keeps_the_existing_markup_contract(): void
    {
        Storage::fake('media');
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/course.jpg', UploadedFile::fake()->image('course.jpg')->get());
        $this->app->usePublicPath(Storage::disk('media')->path(''));
        config(['eraCms.admin.path.assets' => '', 'eraCms.admin.path.img_repository' => 'images/']);
        $course = Course::factory()->create(['title' => 'Course', 'image' => 'course.jpg']);

        $markup = $this->renderer()->renderImageRelation('course_id', $course->id);
        $document = new DOMDocument;
        $document->loadHTML($markup, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $inputs = $xpath->query('//input[@type="hidden" and @name="course_id" and @id="course_id"]');
        $this->assertCount(1, $inputs);
        $this->assertSame((string) $course->id, $inputs->item(0)->getAttribute('value'));
        $options = $xpath->query('//a[@data-image-relation="course_id"]');
        $this->assertCount(1, $options);
        $option = $options->item(0);
        $this->assertSame((string) $course->id, $option->getAttribute('data-image-id'));
        $this->assertContains('active', explode(' ', $option->getAttribute('class')));
        $this->assertContains('thumbnail', explode(' ', $option->getAttribute('class')));
        $images = $xpath->query('.//img', $option);
        $this->assertCount(1, $images);
        $this->assertSame('Course', $images->item(0)->getAttribute('alt'));
        $this->assertSame(era_image_url('course.jpg', config('eraCms.image.admin')), $images->item(0)->getAttribute('src'));
    }

    private function renderer(): object
    {
        return new class
        {
            use AdminFormResolverComponentTrait;

            public function renderImageRelation(string $key, mixed $value, string $foreignKey = 'id'): string
            {
                return (string) $this->renderComponent([
                    'type' => 'relation_image',
                    'model' => Course::class,
                    'foreign_key' => $foreignKey,
                    'label_key' => 'title',
                    'image_field' => 'image',
                ], null, $key, $value);
            }
        };
    }

    /**
     * @return list<string>
     */
    private function renderedImageIds(string $markup): array
    {
        preg_match_all('/data-image-id="([^"]+)"/', $markup, $matches);

        return $matches[1];
    }

    private function renderQueryCount(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->renderer()->renderImageRelation('course_id', '');
        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        return $queryCount;
    }
}
