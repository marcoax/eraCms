<?php

namespace App\eraCms\Admin\Dictionary;

enum FormInputType: string
{
    case TEXT = 'text';
    case STRING = 'string';
    case HIDDEN = 'hidden';
    case NUMBER = 'number';
    case DATE = 'date';
    case TIME = 'time';
    case EMAIL = 'email';
    case PASSWORD = 'password';
    case SELECT = 'select';
    case READONLY = 'readonly';

    case INTEGER = 'integer';
    case BOOLEAN = 'boolean';
    case COMPONENT = 'component';
    case FILEMANAGER = 'filemanager';
    case FILEUPLOAD = 'fileupload';
    case COLOR = 'color';
    case RELATION = 'relation';
    case RELATION_TREE = 'relation_tree';
    case MEDIA = 'media';
    case VUE = 'vue_component';
    case JSON = 'json';

    public static function value(FormInputType $inputType): string
    {

        return $inputType->value;
    }
}
