<?php

namespace App\eraCms\Domain\Store\View\Components;

use App\eraCms\Domain\Store\Order\Resources\OrderResource;
use Illuminate\View\Component;

class OrderListComponent extends Component
{
    public function __construct() {}

    public function getOrders()
    {
        return OrderResource::collection(auth_user()->orders()->latest()->list()->paginate(3));
    }

    public function render()
    {
        return view('eracms_store::order.list');
    }
}
