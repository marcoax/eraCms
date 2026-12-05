<?php

namespace App\View\Components\Website\Ui;

class FormErrorLabel extends BaseComponent
{
    /**
     * FormErrorLabel constructor.
     */
    public function __construct(public string $field, public ?string $bag = null) {}

    public function messages($errors): array
    {
        $bag = $errors->getBag($this->bag);

        return $bag->has($this->name) ? $bag->get($this->name) : [];
    }
}
