<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Website\Requests\AjaxFormRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

class UpdateCartQuantityController extends StoreAPIController
{
    use JsonApiResponse;

    public function __invoke(AjaxFormRequest $request): JsonResponse
    {
        try {
            $result = StoreHelper::updateItemQuantity($request->only('id', 'quantity'));
        } catch (ModelNotFoundException) {
            abort(404, __('api.errors.item_not_found'));
        }

        $message = [
            'text' => __('store.alerts.add_success'),
            'type' => 'success',
            'time' => 3,
        ];

        return $this->setData($result)->responseWithSuccess($message);
    }
}
