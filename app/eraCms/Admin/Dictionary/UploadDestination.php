<?php

namespace App\eraCms\Admin\Dictionary;

use ArrayAccess;

/**
 * Where an upload field's file goes: `Server` uploads it at once through its own
 * endpoint and the form carries only the stored name; `Form` posts the file with
 * the form, which stores it on save. The field spec's `uploadifive` flag decides it.
 */
enum UploadDestination: string
{
    case Server = 'server';
    case Form = 'form';

    /**
     * @param  array<string, mixed>|ArrayAccess<string, mixed>|null  $fieldSpec  the views hand it over as a Collection
     */
    public static function of(array|ArrayAccess|null $fieldSpec): self
    {
        return data_get($fieldSpec, 'uploadifive') ? self::Server : self::Form;
    }

    /**
     * @return list<string>
     */
    public static function fileNameRules(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:255'];
    }
}
