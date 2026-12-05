<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Helpers\AdminFormRelation;
use App\eraCms\Admin\Helpers\AdminTree;

class RelationSetSelectComponent extends SelectBaseComponent
{
    use AdminFormRelation;

    public function render($key, $value): string
    {
        $this->value = $value;
        $this->selected();
        $objRelation = $this->getRelation();
        $objRelationTree = new AdminTree($this->property, $this->model)->getTreeRelation($objRelation, 0);

        return new SelectBaseComponent($this->property, $this->model)->get($objRelationTree, $key, $value, $this->selected);
    }

    public function selected(): mixed
    {
        return $this->selected = ($this->value != '') ? explode(',', $this->value) : '';
    }
}
