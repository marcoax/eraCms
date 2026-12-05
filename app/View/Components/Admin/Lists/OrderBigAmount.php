<?php

namespace App\View\Components\Admin\Lists;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class OrderBigAmount extends Component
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
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.admin.lists.order-big-amount');
    }
}
