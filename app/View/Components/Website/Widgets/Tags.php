<?php

namespace App\View\Components\Website\Widgets;

use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Tags extends Component
{
    /**
     * @var null
     */
    public ?Collection $tags;

    public ?bool $isLinkable;

    public function __construct(?Collection $tags = null, ?bool $isLinkable = false)
    {
        $this->tags = $tags;
        $this->isLinkable = $isLinkable;
    }

    public function render()
    {
        if ($this->isLinkable) {
            return view('components.website.widgets.tags_with_link');
        }

        return view('components.website.widgets.tags');
    }
}
