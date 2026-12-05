<?php

namespace App\View\Components\Website\Ui;

use App\View\Components\Website\Widgets\BaseWidget;
use Illuminate\View\View;

class SinglePagination extends BaseWidget
{
    public $next;

    public $prev;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($next, $prev)
    {
        $this->next = $next;
        $this->prev = $prev;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.website.ui.single-pagination');
    }
}
