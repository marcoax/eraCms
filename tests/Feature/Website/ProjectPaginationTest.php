<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProjectPaginationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Same setup as `CoursesPageTest`: the routes are registered before any request, so only
     * the default locale's unprefixed URIs exist and the redirect middlewares must stay off.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);

        $page = Article::factory()->create();
        $page->translateOrNew('en')->title = 'Projects';
        $page->translateOrNew('en')->slug = 'projects';
        $page->translateOrNew('it')->title = 'Progetti';
        $page->translateOrNew('it')->slug = 'progetti';
        $page->save();
    }

    /**
     * Translated in every language, as the admin always saves it: `PageMeta` builds the
     * alternate links and would otherwise try to save a permalink on a missing translation.
     */
    private function createProject(string $slug, array $attributes = []): Project
    {
        $project = Project::factory()->create($attributes);

        foreach (['en', 'it'] as $locale) {
            $translation = $project->translateOrNew($locale);
            $translation->title = ucfirst($slug);
            $translation->slug = $slug;
            $translation->created_by = 1;
            $translation->update_by = 1;
        }

        $project->save();

        return $project;
    }

    #[Test]
    public function projects_with_the_same_sort_have_stable_neighbours(): void
    {
        $first = $this->createProject('first', ['sort' => 1]);
        $second = $this->createProject('second', ['sort' => 1]);
        $third = $this->createProject('third', ['sort' => 1]);

        $firstVisit = $this->get('/projects/second');
        $secondVisit = $this->get('/projects/second');

        foreach ([$firstVisit, $secondVisit] as $response) {
            $response->assertOk();
            $response->assertViewHas('neighbours', fn (array $neighbours): bool => $neighbours['previous']->is($first)
                && $neighbours['next']->is($third));
            $response->assertSeeInOrder([
                'href="'.$first->getPermalink().'"',
                'href="'.$third->getPermalink().'"',
            ], false);
        }
    }

    #[Test]
    public function an_unpublished_project_opens_without_pagination(): void
    {
        $published = $this->createProject('published');
        $anotherPublished = $this->createProject('another-published');
        $this->createProject('draft', ['is_active' => 0]);

        $response = $this->get('/projects/draft');

        $response->assertOk();
        $response->assertSee('Draft');
        $response->assertViewHas('neighbours', null);
        $response->assertDontSee('href="'.$published->getPermalink().'"', false);
        $response->assertDontSee('href="'.$anotherPublished->getPermalink().'"', false);
    }

    #[Test]
    public function a_lone_project_opens_without_pagination(): void
    {
        $this->createProject('alone');

        $response = $this->get('/projects/alone');

        $response->assertOk();
        $response->assertViewHas('neighbours', null);
    }
}
