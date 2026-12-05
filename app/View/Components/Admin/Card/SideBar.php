<?php

namespace App\View\Components\Admin\Card;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SideBar extends Component
{
    public string $id;

    public function __construct(string $id = '')
    {
        $this->id = $id;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.admin.card.side-bar');
    }
}
