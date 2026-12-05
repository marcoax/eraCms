<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class TypeInputObject extends DataFormObject implements FormObjectContract
{
    public FormInputType $inputType;

    public function __construct(
        FormInputType $inputType,

    ) {

        if (! FormInputType::from($inputType->value)) {
            throw new \InvalidArgumentException('Invalid type');
        }

        $this->inputType = $inputType;

    }

    public static function fromString(string $type): string
    {
        $type = FormInputType::from($type);

        return (new self($type))->get();
    }

    public function get(): string
    {

        return $this->inputType->value;
    }
}
