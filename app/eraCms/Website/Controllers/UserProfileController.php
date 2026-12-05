<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\SeoTools\PageMeta;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function __invoke(): View
    {
        $article = Article::findBySlug('profile', app()->getLocale());
        PageMeta::apply($article);

        return view('website.users.profile', compact('article'));
    }
}
