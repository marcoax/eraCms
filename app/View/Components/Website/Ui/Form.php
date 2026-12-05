<?php

namespace App\View\Components\Website\Ui;

class Form extends BaseComponent
{
    public bool $spoofMethod = false;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(public string $method = 'POST')
    {
        $this->spoofMethod = in_array($this->method, ['PUT', 'PATCH', 'DELETE']);
    }
}
