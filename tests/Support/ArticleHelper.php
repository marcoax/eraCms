<?php

namespace Tests\Support;

use App\Models\Article;
use Illuminate\Database\Eloquent\Model;

trait ArticleHelper
{
    protected function createArticle(array $parameters = []): Model
    {
        return Article::factory()->create($parameters);
    }
}
