<?php

namespace App\View\Components\Admin\Lists\Table;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class BlockList extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(public $article, public AdminSectionConfig $sectionConfig) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|\Closure|string
    {
        return view('components.admin.lists.table.block-list', [
            'actionQueryKeys' => $this->sectionConfig->listQueryStringParameters(),
            'blockItems' => $this->blocks(),
        ]);
    }

    public function blocks()
    {
        return $this->article->blocks_sorted()->get();
    }
}
