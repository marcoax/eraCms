<?php

namespace App\eraCms\Domain\Store\Order\Action;

use App\eraCms\Domain\Store\Order\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Support\Facades\Storage;

class OrderExportAction
{
    public function __construct(private Order $order) {}

    public function exportInJson()
    {
        $data = new OrderResource($this->order);
        Storage::disk('order')->put($this->order->reference.'.json', json_encode($data, JSON_PRETTY_PRINT));
    }
}
