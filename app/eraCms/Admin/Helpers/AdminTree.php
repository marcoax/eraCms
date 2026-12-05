<?php

namespace App\eraCms\Admin\Helpers;

use App\eraCms\Admin\Decorators\AdminForm\AdminFormBaseComponent;

class AdminTree extends AdminFormBaseComponent
{
    protected $tree_collection;

    protected $level;

    public function getTreeRelation($obj, $parent = 0, $level = 0)
    {
        if ($obj->where($this->property['tree_field'], $parent)) {
            $level++;
            if (data_get($this->property, 'order_field')) {
                $obj->sortBy($this->property['order_field']);
            }
            foreach ($obj->where($this->property['tree_field'], $parent) as $item) {
                $item->title = $this->createSeparator($level).$item->title;
                $this->tree_collection[] = $item;
                $this->getTreeRelation($obj, $item->id, $level);
            }
        }

        return $this->tree_collection;
    }

    public function createSeparator($level): string
    {
        return ($level > 1) ? '|'.str_repeat('__', $level) : '';
    }
}
