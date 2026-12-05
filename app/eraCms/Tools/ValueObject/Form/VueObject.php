<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;

class VueObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public string $componentName;

    public bool $required;

    public int $hidden;

    public int $display;

    public string $cssClassElement;

    public array $validation;

    public array $componentData;

    public function __construct(

        string $componentName,
        bool $required = false,
        int $hidden = 0,
        int $display = 1,
        string $cssClassElement = '',
        array $validation = [],
        array $componentData = []
    ) {
        $this->type = FormInputType::value(FormInputType::VUE);
        $this->componentName = $componentName;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->display = $display;
        $this->cssClassElement = $cssClassElement;

        $this->validation = $validation;
        $this->componentData = $componentData;
    }

    public function addComponentData(array $componentData): void
    {

        $this->componentData = $componentData;

    }
}
