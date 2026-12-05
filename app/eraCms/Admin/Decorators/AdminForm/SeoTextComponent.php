<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

class SeoTextComponent extends SeoComponent
{
    public function render($key, $value = '', $locale = ''): string
    {
        return '<seo-text-component
                   name="'.$key.'"
                   '.$this->controlAttributes().'
                   rows="8"
                   model-value="'.e($value).'"
                   :max-chars="'.(int) $this->getMaxWordCount(config('seotools.lara_setting.description')).'">
               </seo-text-component>';
    }
}
