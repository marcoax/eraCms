<?php

namespace App\eraCms\Domain\Course;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CourseViewModel extends WebsiteViewModel
{
    public function index(): View|RedirectResponse
    {
        $article = $this->getCurrentPage();

        if (! $article) {
            return $this->handleMissingPage();
        }

        PageMeta::apply($article);

        return view('website.courses.index', compact('article'));
    }
}
