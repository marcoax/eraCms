<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Store\Cart\Action\CartItemUpdateQuantityAction;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Website\Requests\AjaxFormRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

class UpdateCartQuantityFromStepperController extends StoreAPIController
{
    use JsonApiResponse;

    public function __invoke(AjaxFormRequest $request): JsonResponse
    {
        $cart = (StoreHelper::getSessionCart()) ?: StoreHelper::cartCreate();

        try {
            new CartItemUpdateQuantityAction($cart)->execute(cart_item_id: $request->get('id'), quantity: $request->get('quantity'), action: $request->get('action'));
        } catch (ModelNotFoundException) {
            abort(404, __('api.errors.item_not_found'));
        }

        $data = $this->getCartDataBundle($cart);
        $message = [
            'text' => __('store.alerts.remove_success'),
            'type' => 'success',
            'time' => 3,
        ];

        return $this->setData($data)->responseWithSuccess($message);
    }
}
