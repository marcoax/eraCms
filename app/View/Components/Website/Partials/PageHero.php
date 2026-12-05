<?php

namespace App\View\Components\Website\Partials;

use App\Models\Article;
use Illuminate\View\Component;
use Illuminate\View\View;

class PageHero extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(public Article $article) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return view('components.website.partials.page-hero');
    }

    public function getHeroMedia(): string|View
    {
        return $this->article->image;
    }
}
