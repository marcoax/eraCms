<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\MediaType;

class MediaDocUploadObject extends MediaUploadObject implements FormObjectContract
{
    /** Upload destination: true uploads at once and stores the name in a hidden field; false posts the file with the form. */
    public bool $uploadifive;

    public function __construct(
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        int $display = 1,
        string $lang = '',
        string $extraMsg = '',
        string $hint = '',
        string $default_value = '',
        ?string $folder = null,
        array $validation = [],
        string $accept = '',
        bool $uploadifive = true
    ) {
        parent::__construct(
            required: $required,
            hidden: $hidden,
            label: $label ?: trans('admin.label.doc'),
            display: $display,
            lang: $lang,
            extraMsg: $extraMsg,
            hint: $hint,
            default_value: $default_value,
            mediaType: MediaType::Doc->value,
            folder: $folder,
            validation: $validation,
            accept: $accept,
        );

        $this->uploadifive = $uploadifive;
    }
}
