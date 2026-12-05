<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Faq\FaqViewModel;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class FaqController extends PagesController
{
    public function index(): View|Factory|\Illuminate\View\View
    {
        return new FaqViewModel('faq')->index();
    }
}
