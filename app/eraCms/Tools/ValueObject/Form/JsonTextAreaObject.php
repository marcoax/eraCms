<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

/**
 * An array column edited as JSON text in the admin modal. The text is decoded before validation, so the field's
 * rules see the array it describes; text that is not valid JSON reaches them as a string.
 */
class JsonTextAreaObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public string $cssClassElement;

    public string $cssClassElementModal;

    public function __construct(
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string $cssClassElement = 'col-span-12',
        string $cssClassElementModal = 'col-span-12',
    ) {
        $this->type = FormInputType::JSON->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label;
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->cssClassElement = $cssClassElement;
        $this->cssClassElementModal = $cssClassElementModal;
    }
}
