<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\Models\Order;
use Illuminate\View\Component;

class OrderShippingComponent extends Component
{
    /**
     * @var Order
     */
    public $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function render()
    {
        return view('eracms_store::order.shipping');
    }
}
