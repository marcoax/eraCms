<?php

namespace App\eraCms\Domain\Product\Traits;

trait HasReplacedItem
{
    public function hasReplacedItem(): bool
    {
        return (bool) $this->replaced_code;
    }

    /**
     * @return $this
     */
    public function getReplacedItem(int $i = 0): static
    {
        if ($i == 5) {
            return $this;
        }

        if ($this->hasReplacedItem()) {
            $product = self::findByCode($this->replaced_code);

            if ($product->hasReplacedItem()) {
                return $product->getReplacedItem($i + 1);
            }

            return $product;
        }

        return $this;
    }
}
