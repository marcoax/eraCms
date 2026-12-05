<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Course;
use App\Models\Example;
use App\Models\News;
use App\Models\NewsTranslation;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The date columns are cast, so a model hands the admin form a
 * `Carbon` instead of a preformatted string. Nothing else in the suite looks at
 * what a date field actually renders — the existing admin tests assert the
 * status code and the database row, and would stay green while every date input
 * showed `2026-04-15 00:00:00`.
 */
class AdminDateFieldRenderingTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminOption = $this->getAdminOptionSetUp();
        $this->adminUser = AdminUser::factory()->create();
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($this->adminUser, 'admin');
    }

    #[Test]
    public function a_course_date_renders_in_the_italian_format(): void
    {
        $course = Course::factory()->create(['date_start' => '2026-04-15']);

        $response = $this->get(route('admin_edit', ['section' => 'courses', 'id' => $course->id]));

        $response->assertStatus(200);
        $this->assertSame('15-04-2026', $this->renderedInputValue($response, 'date_start'));
    }

    #[Test]
    public function a_news_date_renders_in_the_italian_format(): void
    {
        $news = News::factory()->create(['published_at' => '2026-04-15']);

        $response = $this->get(route('admin_edit', ['section' => 'news', 'id' => $news->id]));

        $response->assertStatus(200);
        $this->assertSame('15-04-2026', $this->renderedInputValue($response, 'published_at'));
    }

    /**
     * `available_at` was declared `type => string` in the field spec, which
     * routes to InputComponent and would print the `Carbon` verbatim.
     */
    #[Test]
    public function a_variant_availability_renders_in_the_italian_format(): void
    {
        $variant = ProductVariant::factory()->create(['available_at' => '2026-04-15']);

        $response = $this->get(route('admin_edit', ['section' => 'productvariants', 'id' => $variant->id]));

        $response->assertStatus(200);
        $this->assertSame('15-04-2026', $this->renderedInputValue($response, 'available_at'));
    }

    #[Test]
    public function a_news_date_typed_the_italian_way_is_stored_as_a_calendar_date(): void
    {
        $news = News::factory()->create();
        $translation = new NewsTranslation;
        $translation->news_id = $news->id;
        $translation->locale = 'it';
        $translation->title = 'Notizia';
        $translation->created_by = $this->adminUser->id;
        $translation->update_by = $this->adminUser->id;
        $translation->save();

        $response = $this->post(route('admin_update', ['section' => 'news', 'id' => $news->id]), [
            'title' => $news->title,
            'title_it' => $translation->title,
            'published_at' => '04-03-2026',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $news->refresh();

        $this->assertSame('2026-03-04', $news->published_at->toDateString());
    }

    #[Test]
    public function a_variant_availability_typed_the_italian_way_is_stored_as_a_calendar_date(): void
    {
        $variant = ProductVariant::factory()->create();

        $response = $this->post(route('admin_update', ['section' => 'productvariants', 'id' => $variant->id]), [
            'product_id' => $variant->product_id,
            'price' => $variant->price,
            'quantity' => $variant->quantity,
            'quantity_step' => $variant->quantity_step,
            'min_quantity' => $variant->min_quantity,
            'available_for_order' => 1,
            'available_at' => '04-03-2026',
            'is_active' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertSame('2026-03-04', $variant->fresh()->available_at->toDateString());
    }

    #[Test]
    public function the_variant_api_serves_availability_as_an_iso_calendar_date_or_null(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create([
            'code' => 'DATED',
            'available_at' => '2026-03-04',
        ]);
        ProductVariant::factory()->for($product)->create([
            'code' => 'UNDATED',
            'available_at' => null,
        ]);

        $response = $this->getJson(route('admin.product.variant', ['product_id' => $product->id]));

        $response->assertOk();
        $response->assertJsonFragment([
            'code' => 'DATED',
            'available_at' => '2026-03-04',
        ]);
        $response->assertJsonFragment([
            'code' => 'UNDATED',
            'available_at' => null,
        ]);
    }

    /**
     * `examples` is the blueprint every new module is copied from, and the only
     * model mounting `DateRangeObject` — so this is the only place where the
     * `d-m-Y` formatting added to `admin/inputs/date_range.blade.php`
     * is exercised at all.
     */
    #[Test]
    public function an_example_date_range_renders_in_the_italian_format(): void
    {
        $example = Example::factory()->create([
            'date' => '2026-04-15',
            'date_start' => '2026-04-16',
            'date_end' => '2026-04-20',
        ]);

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertStatus(200);
        $this->assertSame('15-04-2026', $this->renderedInputValue($response, 'date'));
        $this->assertSame('16-04-2026', $this->renderedInputValue($response, 'date_start'));
        $this->assertSame('20-04-2026', $this->renderedInputValue($response, 'date_end'));
    }

    /**
     * On a create form there is no model to read, so both inputs fall back to
     * `DateRangeObject`'s `default_value` — which is now empty, leaving the
     * range for the editor to fill. It used to prefill tomorrow through
     * `d-m-y`, printing a two-digit year: the one place in the admin where a
     * date did not read as `d-m-Y`. Asserting empty is what keeps any future
     * default from arriving in a format the rest of the admin does not use.
     */
    #[Test]
    public function a_new_example_starts_with_an_empty_date_range(): void
    {
        $response = $this->get(route('admin_create', ['section' => 'examples']));

        $response->assertStatus(200);

        foreach (['date_start', 'date_end'] as $input) {
            $this->assertSame(
                1,
                preg_match('/name="'.$input.'"\s+type="text"\s+value="(.*?)"/s', $response->getContent(), $matches),
                "The create form does not render a $input input at all."
            );
            $this->assertSame('', $matches[1]);
        }
    }

    /**
     * The other half of the optional end date defect: `date_start` / `date_end` are fillable and the
     * `example_articles` checkboxes sync through the `example_article` pivot,
     * so a post exercises both pieces of schema the migrations were missing.
     */
    #[Test]
    public function an_example_stores_its_date_range_and_its_article_checkboxes(): void
    {
        $example = Example::factory()->create();
        $article = Article::factory()->create();

        $response = $this->post(route('admin_update', ['section' => 'examples', 'id' => $example->id]), [
            'title' => $example->title,
            'title_it' => 'Esempio',
            'article_2_id' => $article->id,
            'sort' => 1,
            'date' => '04-03-2026',
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
            'example_articles' => [$article->id],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $example->refresh();

        $this->assertSame('2026-03-04', $example->date_start->toDateString());
        $this->assertSame('2026-03-05', $example->date_end->toDateString());
        $this->assertTrue($example->articles->contains($article));
    }

    /**
     * The `HH:mm` demo field: created, saved and reopened as the editor
     * typed it, even though MySQL hands a `TIME` column back with seconds.
     */
    #[Test]
    public function an_example_time_is_inserted_saved_and_reopened_as_hours_and_minutes(): void
    {
        $article = Article::factory()->create();

        $response = $this->post(route('admin_store', ['section' => 'examples']), [
            'title' => 'Example',
            'title_it' => 'Esempio',
            'article_2_id' => $article->id,
            'sort' => 1,
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
            'time' => '14:30',
        ]);

        $response->assertSessionHasNoErrors();

        $example = Example::query()->latest('id')->firstOrFail();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertStatus(200);
        $this->assertSame('14:30', $this->renderedInputValue($response, 'time'));
        $response->assertSee('timepicker');

        $example->forceFill(['time' => '09:05:00'])->save();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $this->assertSame('09:05', $this->renderedInputValue($response, 'time'));
    }

    /**
     * An emptied field posts `''`, which `ConvertEmptyStringsToNull` turns into
     * the `null` sent here: this class runs without middleware.
     */
    #[Test]
    public function an_example_time_can_be_emptied(): void
    {
        $example = Example::factory()->create(['time' => '14:30']);
        $article = Article::factory()->create();

        $response = $this->post(route('admin_update', ['section' => 'examples', 'id' => $example->id]), [
            'title' => $example->title,
            'title_it' => 'Esempio',
            'article_2_id' => $article->id,
            'sort' => 1,
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
            'time' => null,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertNull($example->fresh()->time);
    }

    #[Test]
    public function an_example_time_outside_hours_and_minutes_is_rejected(): void
    {
        $example = Example::factory()->create(['time' => '14:30']);
        $article = Article::factory()->create();

        $response = $this->post(route('admin_update', ['section' => 'examples', 'id' => $example->id]), [
            'title' => $example->title,
            'title_it' => 'Esempio',
            'article_2_id' => $article->id,
            'sort' => 1,
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
            'time' => '25:00',
        ]);

        $response->assertSessionHasErrors('time');
        $this->assertSame('14:30', substr($example->fresh()->time, 0, 5));
    }

    /**
     * The admin posts `d-m-Y`; the cast has to read it as a calendar date
     * rather than swap the day and the month.
     */
    #[Test]
    public function a_date_typed_the_italian_way_is_stored_as_a_calendar_date(): void
    {
        $course = Course::factory()->create();

        $response = $this->post(route('admin_update', ['section' => 'courses', 'id' => $course->id]), [
            'category_id' => $course->category_id,
            'title' => $course->title,
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
            'is_active' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertSame('2026-03-04', $course->fresh()->date_start->toDateString());
    }

    /**
     * `DateComponent` used to answer today whenever the column was empty, so an
     * editor who opened a record to change something else saved a date nobody
     * had chosen — a different one each day. An empty column is now an
     * empty field.
     */
    #[Test]
    public function an_empty_date_column_opens_an_empty_field(): void
    {
        $news = News::factory()->create(['published_at' => null]);

        $response = $this->get(route('admin_edit', ['section' => 'news', 'id' => $news->id]));

        $response->assertStatus(200);
        $this->assertSame('', $this->renderedInputValue($response, 'published_at'));
    }

    /**
     * An undated news is published immediately: editing it saves the empty
     * field as it is instead of forcing a date on it.
     */
    #[Test]
    public function an_undated_news_stays_undated_when_updated(): void
    {
        $news = News::factory()->create(['published_at' => null]);
        $this->addItalianTranslation($news);

        $response = $this->post(route('admin_update', ['section' => 'news', 'id' => $news->id]), [
            'title' => $news->title,
            'title_it' => 'Notizia aggiornata',
            'published_at' => '',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertNull($news->refresh()->published_at);
    }

    /**
     * Clearing the date of a scheduled news publishes it now: the empty field
     * is saved as NULL, not ignored.
     */
    #[Test]
    public function clearing_the_date_of_a_scheduled_news_publishes_it(): void
    {
        $news = News::factory()->create(['is_active' => 1, 'published_at' => now()->addWeek()]);
        $this->addItalianTranslation($news);
        $this->assertFalse(News::published()->whereKey($news->id)->exists());

        $response = $this->post(route('admin_update', ['section' => 'news', 'id' => $news->id]), [
            'title' => $news->title,
            'title_it' => 'Notizia',
            'published_at' => '',
            'is_active' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertNull($news->refresh()->published_at);
        $this->assertTrue(News::published()->whereKey($news->id)->exists());
    }

    /**
     * The other half of the same rule: proposing a date is `default_value`'s
     * job, and `AdminForm::formModelHandler()` substitutes it only while the
     * model has no id. Same field as the test above, opposite answer — today on
     * a new record, empty on an existing one.
     */
    #[Test]
    public function a_new_news_is_proposed_today_as_its_publication_date(): void
    {
        $this->travelTo(Carbon::parse('2026-06-12 10:00:00'));
        $response = $this->get(route('admin_create', ['section' => 'news']));

        $response->assertStatus(200);

        $this->assertSame('12-06-2026', $this->renderedInputValue($response, 'published_at'));
    }

    private function addItalianTranslation(News $news): void
    {
        $translation = new NewsTranslation;
        $translation->news_id = $news->id;
        $translation->locale = 'it';
        $translation->title = 'Notizia';
        $translation->created_by = $this->adminUser->id;
        $translation->update_by = $this->adminUser->id;
        $translation->save();
    }

    /**
     * The `value` attribute of a rendered input, or null when the form has no
     * such input at all — which would otherwise read as an empty field.
     */
    private function renderedInputValue(TestResponse $response, string $name): ?string
    {
        $matched = preg_match(
            '/name="'.preg_quote($name, '/').'"[^>]*value="([^"]*)"/s',
            $response->getContent(),
            $matches
        );

        return $matched ? $matches[1] : null;
    }
}
