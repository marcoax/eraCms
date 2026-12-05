<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\News\NewsViewModel;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class NewsController extends Controller
{
    public function news(string $slug = '')
    {
        return new NewsViewModel('news')->handle($slug);
    }

    public function newsByTags(string $tag): View|RedirectResponse
    {
        return new NewsViewModel('news')->index($tag);
    }
}
