<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class InputObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $placeholder;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public array $validation;

    public string|float|int|null $default_value;

    public bool $readonly;

    public function __construct(
        string $type = '',
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        string $placeholder = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        string|float|int|null $default_value = '',
        bool $readonly = false,

    ) {
        $this->type = $type ?: FormInputType::STRING->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.title');
        $this->placeholder = $placeholder ?: trans('admin.label.title');
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->readonly = $readonly;

        $this->setHidden();
    }

    private function setHidden(): void
    {

        if ($this->type === TypeInputObject::fromString(FormInputType::HIDDEN->value)) {
            $this->hidden = true;
        }
    }
}
