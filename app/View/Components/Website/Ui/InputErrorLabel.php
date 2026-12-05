<?php

namespace App\View\Components\Website\Ui;

use Illuminate\Contracts\View\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

class InputErrorLabel extends Component
{
    /**
     * FormErrorLabel constructor.
     */
    public function __construct(public string $for, public ?string $bag = null) {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.website.ui.input-error-label');
    }

    public function messages(ViewErrorBag $errors): array
    {
        $bag = $errors->getBag($this->bag);

        return $bag->has($this->for) ? $bag->get($this->for) : [];
    }
}
