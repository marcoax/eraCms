<?php

namespace App\View\Components\Website\Ui;

class Checkbox extends BaseComponent
{
    /**
     * Checkbox constructor.
     */
    public function __construct(public string $for, public mixed $value = '') {}
}
