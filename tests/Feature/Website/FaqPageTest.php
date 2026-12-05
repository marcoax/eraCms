<?php

namespace Tests\Feature\Website;

use App\Models\Article;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FaqPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
    }

    #[Test]
    public function the_faq_list_is_shown(): void
    {
        Article::factory()->create(['slug' => 'faq']);

        $this->get('/faq')->assertOk()->assertViewIs('website.faq.index');
    }

    #[Test]
    public function the_first_question_is_open_and_the_page_description_is_in_the_heading(): void
    {
        Article::factory()->create(['slug' => 'faq', 'description' => 'Intro of the faq page']);
        $first = Faq::factory()->create(['title' => 'First question', 'description' => 'First answer', 'sort' => 1]);
        $second = Faq::factory()->create(['title' => 'Second question', 'description' => 'Second answer', 'sort' => 2]);

        $this->get('/faq')
            ->assertOk()
            ->assertSee('page-heading__lead', false)
            ->assertSee('Intro of the faq page')
            ->assertSee('aria-controls="item_'.$first->id.'"', false)
            ->assertSeeInOrder(['aria-expanded="true"', 'First answer', 'aria-expanded="false"', 'id="item_'.$second->id.'"', 'hidden'], false);
    }

    #[Test]
    public function a_faq_detail_url_is_not_found(): void
    {
        Article::factory()->create(['slug' => 'faq']);

        $this->get('/faq/any-question')->assertNotFound();
    }
}
