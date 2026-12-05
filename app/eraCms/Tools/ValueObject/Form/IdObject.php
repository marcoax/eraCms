<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class IdObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public int $display;

    public bool $pkey;

    public function __construct(
        int $hidden = 1,
        string $label = '',
        int $display = 0,
    ) {
        $this->type = FormInputType::INTEGER->value;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.id');
        $this->display = $display;
        $this->required = true;
        $this->pkey = 1;
    }
}
