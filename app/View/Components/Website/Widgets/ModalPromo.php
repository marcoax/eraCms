<?php

namespace App\View\Components\Website\Widgets;

use App\Models\Widget;
use App\View\Components\Website\Ui\Modal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;

class ModalPromo extends Modal
{
    private string $widget;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->withName('modal-promo');
        $this->widget = $this->componentName;
        $this->model = Cache::store('file')->remember(Widget::cachedKey($this->widget), config('cache.ttl', 3600), function () {
            return Widget::firstWhere('code', $this->widget);
        });
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string|\Closure
    {
        if ($this->model) {
            return view('components.website.widgets.modal-promo');
        }

        return '';
    }
}
