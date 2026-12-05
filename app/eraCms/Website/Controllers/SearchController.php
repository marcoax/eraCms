<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Support\SearchViewModel;

class SearchController extends PagesController
{
    public function index(string $slug = '')
    {
        return new SearchViewModel('search')->handle($slug);
    }
}
