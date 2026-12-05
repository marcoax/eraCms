<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Helpers\AdminFormRelation;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class RelationCheckBoxesComponent extends SelectBaseComponent
{
    use AdminFormRelation;

    public function render($key): Factory|View|\Illuminate\View\View
    {
        $objRelation = $this->getRelation();
        $selected = $this->model->{$this->property['relation_name']}->pluck('id')->toArray();

        return view('admin.inputs.checkboxes_grid', ['properties' => $this->property, 'objRelation' => $objRelation, 'selected' => $selected, 'key' => $key, 'group' => $this->groupAttributes()]);
    }
}
