<?php

namespace App\eraCms\Admin\Decorators;

use App\eraCms\Admin\Dictionary\ListFieldType;

class AdminListViewComponent extends AdminListComponent
{
    public function render(): mixed
    {
        $item = $this;

        return view(ListFieldType::from($this->item['type'])->view(), compact('item'));
    }
}
