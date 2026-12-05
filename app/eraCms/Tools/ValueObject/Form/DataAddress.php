<?php

namespace App\eraCms\Tools\ValueObject\Form;

class DataAddress extends DataFormObject implements FormObjectContract
{
    public string $type = 'component';

    public bool $required;

    public int $hidden;

    public string $label;

    public int $display;

    public array $validation;

    public function __construct(
        bool $required = true,
        int $hidden = 0,
        string $label = '',
        int $display = 1,
        array $validation = []
    ) {

        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.address');
        $this->display = $display;
        $this->validation = $validation ?: [
            'street' => ['required'],
            'number' => ['required'],
            'zip_code' => ['required'],
        ];
    }
}
