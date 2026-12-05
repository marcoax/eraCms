<?php

namespace App\View\Components\Website\Slider;

use App\eraCms\Website\Facades\EraFeatures;
use App\Models\Article;
use App\Models\HpSlider;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Class Slider.
 */
class Slider extends Component
{
    const HP_SLIDER_TYPE = 'HP_SLIDER_TYPE';

    /**
     * The home article's video, linked from every slide of the Swiper and Ken
     * Burns sliders; null when it has none.
     */
    public ?string $videoUrl = null;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct() {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return view('components.website.slider.index');
    }

    /**
     * get th HP slides.
     */
    public function slides(): mixed
    {
        return Cache::store('file')->remember(HpSlider::cachedKey('home:hpslider.sort'), config('cache.ttl', 3600), function () {
            return HpSlider::active()->get()->sortByFeatures('home:hpslider.sort');
        });

    }

    protected function homeVideoUrl(?Article $home): ?string
    {
        return $home?->hasVideo() ? $home->getVideoUrl() : null;
    }

    protected function canRenderView(string $type): bool
    {
        if (EraFeatures::getFeature(self::HP_SLIDER_TYPE) === $type) {
            return true;
        }

        return false;
    }
}
