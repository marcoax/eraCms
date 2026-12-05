<?php

declare(strict_types=1);

namespace App\View\Components\Website\Masonry;

use Illuminate\View\Component;
use Illuminate\View\View;

class Index extends Component
{
    public $items;

    /**
     * @var null
     */
    public mixed $categories;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($items, $categories = null)
    {
        $this->items = $items;
        $this->categories = $categories;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.website.masonry.index');
    }
}
