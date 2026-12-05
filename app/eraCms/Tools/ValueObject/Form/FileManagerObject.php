<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormComponentType;

class FileManagerObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public int $display;

    public string $extraMsg;

    public string $hint;

    public ?int $default_value;

    public string|array $collection;

    public function __construct(

        bool $required = false,
        int $hidden = 0,
        string $label = '',
        int $display = 1,
        string $extraMsg = '',
        string $hint = '',
        ?int $default_value = null,
        string|array $collection = ''
    ) {
        $this->type = FormComponentType::FILEMANAGER->value;
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label;
        $this->display = $display;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;

        $this->collection = $collection;
    }
}
