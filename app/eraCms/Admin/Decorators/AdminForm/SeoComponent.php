<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

abstract class SeoComponent extends InputComponent
{
    public function getMaxWordCount($default): mixed
    {
        return data_get($this->property, 'max', $default);
    }
}
