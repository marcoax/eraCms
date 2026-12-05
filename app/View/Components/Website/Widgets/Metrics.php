<?php

namespace App\View\Components\Website\Widgets;

use App\Models\Metric;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

class Metrics extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string
    {
        return view('components.website.widgets.metrics');
    }

    public function getItems()
    {
        return Cache::store('file')->remember(Metric::cachedKey('sorted'), config('cache.ttl', 3600), function () {
            return Metric::sorted()->get();
        });

    }
}
