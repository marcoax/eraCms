<?php

namespace App\View\Components\Website\Ui;

use Illuminate\Contracts\View\View;

class Input extends BaseComponent
{
    /**
     * Input constructor.
     */
    public function __construct(
        public $for,
        public string $type = 'text',
        public bool $enableError = true,
        public string $placeholder = '',
        public ?string $inputId = null,
    ) {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        if ($this->viewExist('components.website.ui.'.$this->type)) {
            return view('components.website.ui.'.$this->type);
        }

        return view('components.website.ui.input');
    }
}
