<?php

namespace App\eraCms\Domain\Faq;

use App\eraCms\Domain\Website\WebsiteViewModel;
use App\eraCms\SeoTools\PageMeta;
use App\Models\Faq;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class FaqViewModel extends WebsiteViewModel
{
    public function index(): View|Factory|\Illuminate\View\View
    {
        $article = $this->getCurrentPage();
        $faqs = Faq::sorted()->get();
        PageMeta::apply($article);

        return view('website.faq.index', compact('article', 'faqs'));
    }
}
