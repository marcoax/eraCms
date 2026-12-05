<?php

namespace App\eraCms\Domain\Product\Support;

class ProductTitle
{
    private $attribute;

    private string $sep;

    public function __construct($attribute, string $sep = ' - ')
    {
        $this->attribute = $attribute;
        $this->sep = $sep;
    }

    public function __toString(): string
    {
        return $this->make();
    }

    protected function make(): string
    {
        $data = collect([]);
        if ($this->attribute?->product) {
            $data->push($this->attribute->product->title);
        }
        $data->push($this->attribute->label);

        return $data->implode($this->sep);
    }
}
