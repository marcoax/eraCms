<?php

namespace App\eraCms\Tools\ValueObject\Form;

class WysiwygObject extends TextAreaObject implements FormObjectContract
{
    public string $cssClass = 'wysiwyg';

    public function __construct(
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        float|int|string $default_value = '',
        string $cssClassElement = '',
        string $cssClassElementModal = ''
    ) {
        parent::__construct($required, $hidden, $label, $placeholder, $display, $extraMsg, $hint, $default_value, $cssClassElement, $cssClassElementModal, $this->cssClass);
    }
}
