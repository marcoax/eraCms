<?php

namespace App\View\Components\Website\Partials;

use App\Models\Block;
use Illuminate\View\Component;
use Illuminate\View\View;

class PageBlock extends Component
{
    /**
     * @var Block
     */
    public $item;

    public $class;

    public function __construct(?Block $item, string $class = '')
    {
        $this->item = $item;
        $this->class = $class;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        if (! $this->item) {
            return '';
        }

        return view('components.website.partials.page-block');
    }
}
