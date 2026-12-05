<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Store\Cart\Action\ResetCartAction;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResetCartController extends StoreAPIController
{
    use JsonApiResponse;

    public function __invoke(Request $request): JsonResponse
    {
        $cart = StoreHelper::getSessionCart();
        if ($cart) {
            new ResetCartAction($cart)->execute();

            return $this->responseWithSuccess();
        }
        $message = [
            'text' => __('js.generic_error_occurred'),
            'type' => 'danger',
            'time' => 3,
        ];

        return $this->setHttpStatus(400)->setMsg($message)->apiResponse();
    }
}
