<?php

namespace Tests\Feature\Website;

use App\eraCms\Domain\Course\CourseViewModel;
use App\Models\Article;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursesPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `routes/web.php` prefixes the frontend routes with `LaravelLocalization::setLocale()`,
     * which reads the URL — and the routes are registered while the test app boots, before
     * any request exists. The prefix is therefore empty here and only the default locale's
     * translated URIs are registered, so the page lives at `/courses`, never `/en/courses`.
     * The two redirect middlewares would bounce that unprefixed URL to `/en`.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    /**
     * The page is an `Article` whose slug is the localized route segment:
     * `courses` in English, `corsi` in Italian.
     */
    private function createCoursesPage(): Article
    {
        $article = Article::factory()->create();
        $article->translateOrNew('en')->title = 'Courses';
        $article->translateOrNew('en')->slug = 'courses';
        $article->translateOrNew('it')->title = 'Corsi';
        $article->translateOrNew('it')->slug = 'corsi';
        $article->save();

        return $article;
    }

    #[Test]
    public function the_page_lists_the_upcoming_courses(): void
    {
        $this->createCoursesPage();
        $course = Course::factory()->create([
            'title' => 'Basket Weaving',
            'date_start' => '2027-03-01',
            'date_end' => '2027-03-03',
        ]);

        $response = $this->get('/courses');

        $response->assertOk();
        $response->assertSee('Courses');
        $response->assertSee('Basket Weaving');
        $response->assertSee('01.03.2027 - 03.03.2027');
        $response->assertSee($course->category->title);
    }

    #[Test]
    public function a_single_day_course_shows_one_date(): void
    {
        $this->createCoursesPage();
        Course::factory()->create([
            'date_start' => '2027-03-01',
            'date_end' => '2027-03-01',
        ]);

        $this->get('/courses')->assertOk()->assertSee('01.03.2027')->assertDontSee('01.03.2027 - ');
    }

    #[Test]
    public function a_course_without_an_end_date_shows_one_date(): void
    {
        $this->createCoursesPage();
        Course::factory()->create([
            'date_start' => '2027-03-01',
            'date_end' => null,
        ]);

        $this->get('/courses')->assertOk()->assertSee('01.03.2027');
    }

    #[Test]
    public function a_course_that_has_already_started_is_not_listed(): void
    {
        $this->createCoursesPage();
        Course::factory()->create([
            'title' => 'Last Year Course',
            'date_start' => now()->subMonth()->toDateString(),
            'date_end' => now()->subWeek()->toDateString(),
        ]);

        $response = $this->get('/courses');

        $response->assertOk();
        $response->assertDontSee('Last Year Course');
        $response->assertSee('No courses are scheduled at this time');
    }

    #[Test]
    public function an_inactive_course_is_not_listed(): void
    {
        $this->createCoursesPage();
        Course::factory()->create(['title' => 'Draft Course', 'is_active' => false]);

        $this->get('/courses')->assertOk()->assertDontSee('Draft Course');
    }

    #[Test]
    public function the_empty_state_is_shown_when_no_course_is_upcoming(): void
    {
        $this->createCoursesPage();

        $this->get('/courses')->assertOk()->assertSee('No courses are scheduled at this time');
    }

    #[Test]
    public function a_missing_page_article_redirects_home_instead_of_rendering_empty(): void
    {
        $this->get('/courses')->assertRedirect('/');
    }

    /**
     * The Italian URL cannot be reached over HTTP here (see `setUp()`), so the locale
     * contract is asserted where it actually lives: the route translation names the
     * article slug, and the view model resolves that slug under the Italian locale.
     */
    #[Test]
    public function the_italian_locale_resolves_its_own_page_slug(): void
    {
        $this->createCoursesPage();
        $this->app->setLocale('it');

        $this->assertSame('corsi', __('routes.courses'));

        $view = (new CourseViewModel(__('routes.courses')))->index();

        $this->assertSame('Corsi', $view->getData()['article']->title);
    }
}
