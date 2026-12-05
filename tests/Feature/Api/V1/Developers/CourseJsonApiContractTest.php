<?php

namespace Tests\Feature\Api\V1\Developers;

use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseJsonApiContractTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        // `index` serves upcoming courses only, so the shared fixture has to
        // start in the future or it disappears from every collection assertion.
        $this->course = Course::factory()->create([
            'is_active' => 1,
            'date_start' => '2099-03-04',
            'date_end' => null,
        ]);
    }

    #[Test]
    public function show_returns_a_json_api_document(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');

        $response->assertJsonPath('data.type', 'courses');
        $response->assertJsonPath('data.id', (string) $this->course->id);
        $response->assertJsonPath('jsonapi.version', '1.1');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.available_locales', ['en', 'it']);
    }

    #[Test]
    public function the_attributes_are_the_agreed_whitelist(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}");

        $this->assertSame([
            'title', 'subtitle', 'description',
            'date_start', 'date_end', 'duration', 'timetable',
            'location', 'link',
            'image', 'thumbnail', 'is_active',
            'created_at', 'updated_at',
        ], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function the_identifier_and_the_foreign_key_are_never_attributes(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}");

        $response->assertJsonMissingPath('data.attributes.id');
        $response->assertJsonMissingPath('data.attributes.type');
        $response->assertJsonMissingPath('data.attributes.category_id');
    }

    /**
     * R09: `date_start` is a calendar date. Serialising the Carbon cast would
     * add a midnight timestamp the column never carried.
     */
    #[Test]
    public function dates_are_calendar_dates_without_a_time(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}");

        $response->assertJsonPath('data.attributes.date_start', '2099-03-04');
        $response->assertJsonPath('data.attributes.date_end', null);
    }

    #[Test]
    public function relationships_are_absent_until_the_client_asks_for_them(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}");

        $response->assertJsonMissingPath('data.relationships');
        $response->assertJsonMissingPath('included');
    }

    #[Test]
    public function the_category_is_included_on_request(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}?include=category");

        $response->assertJsonPath('data.relationships.category.data.type', 'categories');
        $response->assertJsonPath(
            'data.relationships.category.data.id',
            (string) $this->course->category_id
        );
        $response->assertJsonPath('included.0.type', 'categories');
        $response->assertJsonPath('included.0.attributes.title', $this->course->category->title);
    }

    /**
     * R38: the include costs the same for one record as for ten. Without the
     * eager load derived from `$relationships`, `loadMissing()` fires once per
     * resource instance.
     */
    #[Test]
    public function the_include_does_not_cost_a_query_per_record(): void
    {
        Course::factory()->count(4)->create(['is_active' => 1]);

        $queries = 0;
        \DB::listen(function () use (&$queries) {
            $queries++;
        });

        $this->getJson('/api/v1/courses?include=category')->assertStatus(200);
        $withFive = $queries;

        Course::factory()->count(5)->create(['is_active' => 1]);
        $queries = 0;
        $this->getJson('/api/v1/courses?include=category')->assertStatus(200);

        $this->assertSame($withFive, $queries);
    }

    #[Test]
    public function sparse_fieldsets_narrow_the_attributes(): void
    {
        $response = $this->getJson("/api/v1/courses/{$this->course->id}?fields[courses]=title,link");

        $this->assertSame(['title', 'link'], array_keys($response->json('data.attributes')));
    }

    #[Test]
    public function index_paginates_and_keeps_the_locale_meta(): void
    {
        Course::factory()->count(2)->create(['is_active' => 1, 'date_start' => '2099-04-01']);

        $response = $this->getJson('/api/v1/courses');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.api+json');
        $response->assertJsonPath('data.0.type', 'courses');
        $response->assertJsonPath('meta.locale', 'en');
        $response->assertJsonPath('meta.per_page', 10);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    /**
     * Soonest first — a calendar of upcoming courses reads forwards, not
     * backwards. R39: the tie-break on the primary key is what keeps two
     * courses starting the same day from swapping places between pages.
     */
    #[Test]
    public function the_collection_is_ordered_by_start_date_ascending(): void
    {
        $sooner = Course::factory()->create(['is_active' => 1, 'date_start' => '2099-01-01']);
        $sameDay = Course::factory()->create(['is_active' => 1, 'date_start' => '2099-03-04']);

        $response = $this->getJson('/api/v1/courses');

        $this->assertSame(
            [$sooner->id, $this->course->id, $sameDay->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function index_hides_inactive_courses(): void
    {
        Course::factory()->create(['is_active' => 0, 'date_start' => '2099-05-01']);

        $response = $this->getJson('/api/v1/courses');

        $this->assertSame(
            [$this->course->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    /**
     * `index` is a calendar of what is still to come: a course that has already
     * started is filtered out by `upcoming()`. The boundary is the day, not the
     * instant — a course starting today is still upcoming at any hour of it.
     */
    #[Test]
    public function index_hides_courses_that_have_already_started(): void
    {
        Course::factory()->create(['is_active' => 1, 'date_start' => now()->subDay()->toDateString()]);
        $startingToday = Course::factory()->create([
            'is_active' => 1,
            'date_start' => now()->toDateString(),
        ]);

        $response = $this->getJson('/api/v1/courses');

        $this->assertSame(
            [$startingToday->id, $this->course->id],
            array_map('intval', array_column($response->json('data'), 'id'))
        );
    }

    #[Test]
    public function show_returns_404_for_an_inactive_course(): void
    {
        $inactive = Course::factory()->create(['is_active' => 0]);

        $this->getJson("/api/v1/courses/{$inactive->id}")->assertStatus(404);
    }

    /**
     * R23: `index` and `show` call the same scope. A course that has already
     * started leaves the calendar and stops answering on its own id — the
     * decision is that a past course is not a public resource, so its URL does
     * not survive the day it runs.
     */
    #[Test]
    public function show_returns_404_for_a_course_that_has_already_started(): void
    {
        $past = Course::factory()->create([
            'is_active' => 1,
            'date_start' => now()->subDay()->toDateString(),
        ]);

        $this->getJson("/api/v1/courses/{$past->id}")->assertStatus(404);

        // The boundary is the day: a course starting today is still reachable.
        $today = Course::factory()->create([
            'is_active' => 1,
            'date_start' => now()->toDateString(),
        ]);

        $this->getJson("/api/v1/courses/{$today->id}")->assertStatus(200);
    }

    #[Test]
    public function show_returns_404_for_a_missing_id(): void
    {
        $this->getJson('/api/v1/courses/99999')->assertStatus(404);
    }

    /**
     * R03b: without the route constraint the `int $id` hint turns a non-numeric
     * segment into a TypeError, answering 500 where the contract promises 404.
     */
    #[Test]
    public function a_non_numeric_identifier_is_not_a_server_error(): void
    {
        $this->getJson('/api/v1/courses/abc')->assertStatus(404);
    }

    #[Test]
    public function the_endpoints_require_authentication(): void
    {
        $this->refreshApplication();

        $this->getJson('/api/v1/courses')->assertStatus(401);
        $this->getJson('/api/v1/courses/1')->assertStatus(401);
    }

    /**
     * R15: the included category is a leaf even though `CategoryResource` declares
     * `parent` for the categories endpoint, so a nested include stays inert.
     */
    #[Test]
    public function the_included_category_is_a_leaf(): void
    {
        $parent = Category::factory()->create();
        $this->course->category->update(['parent_id' => $parent->id]);

        $response = $this->getJson("/api/v1/courses/{$this->course->id}?include=category.parent");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'included');
        $response->assertJsonPath('included.0.id', (string) $this->course->category_id);
        $response->assertJsonMissingPath('included.0.relationships');
    }
}
