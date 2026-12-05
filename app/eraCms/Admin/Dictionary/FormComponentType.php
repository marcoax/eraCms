<?php

namespace App\eraCms\Admin\Dictionary;

enum FormComponentType: string
{
    case COMPONENT = 'component';
    case FILEMANAGER = 'filemanager';
    case COLOR = 'Color';
    case VUE = 'vue_component';

    public static function value(FormComponentType $inputType): string
    {
        return $inputType->value;
    }
}
