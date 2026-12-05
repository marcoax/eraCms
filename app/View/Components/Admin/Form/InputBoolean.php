<?php

namespace App\View\Components\Admin\Form;

use Illuminate\Contracts\View\View;

class InputBoolean extends Input
{
    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.admin.form.input-boolean');
    }
}
