<?php

namespace App\View\Components\Admin\Form;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FormComponent extends Component
{
    public function __construct(public $for, public $method = 'POST', public $action = '') {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {

        return view('components.admin.form.form');
    }
}
