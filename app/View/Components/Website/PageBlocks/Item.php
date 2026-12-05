<?php

namespace App\View\Components\Website\PageBlocks;

use App\Models\Block;
use Illuminate\View\View;

/**
 * Class Item.
 */
class Item extends Lists
{
    public string $type;

    public Block $block;

    public function __construct(Block $block, string $type)
    {
        $this->block = $block;
        $this->block->load('template'); // load template  relations
        $this->type = $type;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return view('components.website.page-blocks.'.$this->template());
    }

    public function template()
    {
        return $this->block->template->value;
    }
}
