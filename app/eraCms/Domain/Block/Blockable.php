<?php

namespace App\eraCms\Domain\Block;

trait Blockable
{
    /**
     * @return mixed
     */
    public function blocks()
    {
        return $this->morphMany('App\Models\Block', 'model');
    }

    public function blocks_sorted()
    {
        return $this->blocks()->sorted();
    }

    /**
     * @return mixed
     */
    public function blockById($id)
    {
        return $this->block($id);
    }

    public function block($id, $field = 'id')
    {
        return $this->blocks()->where($field, $id)->first();
    }

    public function hasBlocks()
    {
        return $this->blocks()->count();
    }
}
