<?php

namespace App\eraCms\Domain\Product;

trait ProductAttributePresenter
{
    public function getLabelAttribute(): string
    {
        return $this->group->name.': '.$this->name;
    }

    /**
     * @return string
     */
    public function getLocalizedLabel(string $locale, string $sep = ': ')
    {
        return $this->group->{'name:'.$locale}.$sep.$this->{'name:'.$locale};
    }
}
