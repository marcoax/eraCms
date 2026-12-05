<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Article\ArticleViewModel;
use App\Http\Controllers\Controller;

class PagesController extends Controller
{
    public function home()
    {
        return new ArticleViewModel()->handle('home');
    }

    public function pages(string $parent, string $child = '')
    {
        return new ArticleViewModel()->handle($parent, $child);
    }
}
