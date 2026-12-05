<?php

namespace App\eraCms\Domain\Store\Controllers\Order;

use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

use function view;

class OrderResultController extends Controller
{
    public function view($token)
    {
        $order = StoreHelper::getOrderByToken($token);

        if ($order && $order->isOwnedBy(Auth::user())) {
            $payment = $order->payment;

            return view('eracms_store::order.confirm', compact('order', 'payment'));
        } else {
            return Redirect::to('/');
        }
    }
}
