<?php

namespace Tests\Unit\Tools;

use App\eraCms\Tools\AdminUrl;
use App\Models\Article;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUrlTest extends TestCase
{
    #[Test]
    public function it_builds_the_admin_path_of_an_action(): void
    {
        $this->assertSame(config('eraCms.admin.option.path').'/list', (new AdminUrl)->action('/list'));
    }

    #[Test]
    public function it_pluralizes_the_model_name_of_a_collection_url(): void
    {
        $this->assertSame(
            url(config('eraCms.admin.option.path').'/list/articles'),
            (new AdminUrl)->to('/list', 'article')
        );
    }

    #[Test]
    public function it_appends_the_id_of_a_record_url(): void
    {
        $this->assertSame(
            url(config('eraCms.admin.option.path').'/edit/articles/42'),
            (new AdminUrl)->to('/edit', 'article', id: 42)
        );
    }

    #[Test]
    public function it_takes_the_model_name_from_the_class_of_an_object(): void
    {
        $article = new Article;
        $article->id = 7;

        $this->assertSame(
            url(config('eraCms.admin.option.path').'/edit/articles/7'),
            (new AdminUrl)->to('/edit', $article, id: $article->id)
        );
    }

    #[Test]
    public function it_carries_over_the_allowed_parameters_of_the_current_request(): void
    {
        $this->swapRequest('page=3&search=shoes&secret=1');

        $this->assertSame(
            url(config('eraCms.admin.option.path').'/list/articles').'?page=3&search=shoes',
            (new AdminUrl)->to('/list', 'article', ['page', 'search'])
        );
    }

    #[Test]
    public function it_omits_the_query_string_when_no_parameter_is_allowed(): void
    {
        $this->swapRequest('page=3');

        $this->assertSame(
            url(config('eraCms.admin.option.path').'/list/articles'),
            (new AdminUrl)->to('/list', 'article')
        );
    }

    private function swapRequest(string $queryString): void
    {
        $this->app->instance('request', Request::create('/'.config('eraCms.admin.option.path').'/list/articles?'.$queryString));
    }
}
