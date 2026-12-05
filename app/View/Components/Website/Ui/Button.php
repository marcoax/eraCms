<?php

namespace App\View\Components\Website\Ui;

use App\View\Components\Website\Widgets\BaseWidget;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

class Button extends BaseWidget
{
    public $item;

    /**
     * @var null
     */
    public mixed $route;

    /**
     * @var null
     */
    protected mixed $label;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($item = null, $route = null, $label = null)
    {
        $this->item = $item;
        $this->route = $route;
        $this->label = $label;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.website.ui.button');
    }

    public function getLink(): ?string
    {
        if (Str::startsWith(optional($this->item)->link, ['http', 'https'])) {
            return $this->item->link;
        }

        return ($this->route)
            ? route($this->route)
            : page_permalink_by_id($this->item->link);
    }

    public function getLabel()
    {
        return $this->label ?? $this->item?->btn_title;
    }
}
