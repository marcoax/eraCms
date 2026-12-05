<?php

namespace App\eraCms\Domain\Store\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AddressComponent extends Component
{
    public string $address;

    public string $label;

    public function __construct(string $address, string $label)
    {
        $this->address = strip_tags($address, '<br>');
        $this->label = $label;
    }

    /**
     * @return View|string
     */
    public function render()
    {
        return view('eracms_store::partials.address');
    }
}
