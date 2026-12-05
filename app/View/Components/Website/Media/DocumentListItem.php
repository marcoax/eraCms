<?php

namespace App\View\Components\Website\Media;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class DocumentListItem extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(public $item) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.website.media.document-list-item');
    }
}
