<?php

namespace App\View\Components\Website\Slider;

use App\Models\Article;
use Illuminate\View\View;

class Swiper extends Slider
{
    const TYPE = 'swiper';

    public function __construct(public ?Article $article = null)
    {
        $this->videoUrl = $this->homeVideoUrl($article);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return ($this->canRenderView(self::TYPE))
            ? view('components.website.slider.'.self::TYPE)
            : '';
    }
}
