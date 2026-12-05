<?php

namespace App\eraCms\Domain\Block;

trait BlockPresenter
{
    /**
     * @return mixed
     */
    public function getBtnTitleAttribute(?string $value)
    {
        return $value ?: (($this->title) ?: $this->subtitle);
    }
}
