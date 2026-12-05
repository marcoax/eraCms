<?php

namespace App\eraCms\Admin\Dictionary;

enum ListFieldType: string
{
    case BOOLEAN = 'boolean';
    case COLOR = 'color';
    case CUSTOM = 'custom';
    case DATE = 'date';
    case EDITABLE = 'editable';
    case GROUP_BY_SEPARATOR = 'group_by_separator';
    case IMAGE = 'image';
    case INTEGER = 'integer';
    case LOCALE = 'locale';
    case READONLY = 'readonly';
    case RELATION = 'relation';
    case RELATION_IMAGE = 'relation_image';
    case STRING = 'string';
    case TEXT = 'text';
    case UPLOAD = 'upload';

    public function view(): ?string
    {
        return match ($this) {
            self::CUSTOM => 'admin.list.custom',
            self::READONLY => 'admin.list.readonly',
            default => null,
        };
    }
}
