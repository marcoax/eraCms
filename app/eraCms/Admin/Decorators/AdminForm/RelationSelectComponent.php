<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use App\eraCms\Admin\Helpers\AdminFormRelation;

class RelationSelectComponent extends SelectBaseComponent
{
    use AdminFormRelation;

    public function render($key, $value): string
    {
        $this->selected();
        $objRelation = $this->getRelation($this->selected);

        return new SelectBaseComponent($this->property, $this->model)->get($objRelation, $key, $value, $this->selected);
    }
}
