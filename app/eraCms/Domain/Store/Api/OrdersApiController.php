<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Domain\Store\Order\Resources\OrderResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrdersApiController extends StoreAPIController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $word = $request->get('word');
        $orders = auth_user()->orders()->latest()->list();

        $orders->when($word, function ($query) use ($word) {
            return $query->where('reference', 'like', "%$word%");
        });

        $data = $orders->paginate(25);

        $data->appends($request->all());

        return OrderResource::collection($data);
    }
}
