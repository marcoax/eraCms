<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

class SeoStringComponent extends SeoComponent
{
    public function render($key, $value = '', $locale = ''): string
    {
        return '<seo-input-component
                   name="'.$key.'"
                   '.$this->controlAttributes().'
                   model-value="'.e($value).'"
                   :max-chars="'.(int) $this->getMaxWordCount(config('seotools.lara_setting.title')).'">
               </seo-input-component>';
    }
}
