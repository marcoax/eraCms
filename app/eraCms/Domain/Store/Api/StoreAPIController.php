<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Website\Controllers\APIController;
use App\eraCms\Website\Requests\AjaxFormRequest;
use Illuminate\Http\JsonResponse;

class StoreAPIController extends APIController
{
    use JsonApiResponse;

    public mixed $error = '';

    public function storeCartItemAdd(AjaxFormRequest $request): JsonResponse
    {
        $result = StoreHelper::cartItemAdd($request->only('product_id', 'quantity', 'product_variant_id'));

        $message = [
            'text' => __('store.alerts.add_success'),
            'type' => 'success',
            'time' => 3,
        ];

        return $this->setData($result)->responseWithSuccess($message);
    }

    public function storeCartItemRemove(AjaxFormRequest $request): JsonResponse
    {
        $result = StoreHelper::cartItemRemove($request->id);

        if ($result) {
            $message = [
                'text' => __('store.alerts.remove_success'),
                'type' => 'success',
                'time' => 3,
            ];

            return $this->setData($result)->responseWithSuccess($message);
        }

        $message = [
            'text' => __('store.alerts.remove_fail'),
            'type' => 'warning',
            'time' => 5,
        ];

        return $this->setMsg($message)->apiResponse();
    }

    protected function getCartDataBundle($cart): array
    {
        return [
            'cart' => $cart,
            'cart_items' => StoreHelper::getCartItems($cart),
            'cart_count' => StoreHelper::getCartItemCount($cart),
        ];
    }
}
