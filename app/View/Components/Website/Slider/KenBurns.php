<?php

namespace App\View\Components\Website\Slider;

use App\Models\Article;
use Illuminate\View\View;

/**
 * Class Slider.
 */
class KenBurns extends Slider
{
    const TYPE = 'ken-burns';

    public function __construct(public ?Article $article)
    {
        $this->videoUrl = $this->homeVideoUrl($article);
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return ($this->canRenderView(self::TYPE) && $this->article?->slug === 'home')
            ? view('components.website.slider.'.self::TYPE)
            : '';
    }
}
