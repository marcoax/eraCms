<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Admin\Requests\PriceRuleRequest;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Store\PriceRules\Action\CreatePriceRuleAction;
use App\eraCms\Domain\Store\PriceRules\Action\DeletePriceRuleAction;
use App\eraCms\Domain\Store\PriceRules\Action\UpdatePriceRuleAction;
use App\eraCms\Domain\Store\PriceRules\Resources\PriceRuleResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class AdminProductDiscountRulesController extends ApiController
{
    use JsonApiResponse;

    public function index(string $product_code): Product
    {
        return Product::query()->where('code', $product_code)->firstOrFail()->load('price_rules');
    }

    public function store(PriceRuleRequest $request): JsonResponse
    {
        $price_rule = new CreatePriceRuleAction(data: $request->validated())->execute();

        return $this->responseSuccess('OK')
            ->setData(new PriceRuleResource($price_rule))
            ->apiResponse();
    }

    public function update(PriceRuleRequest $request, int $id): JsonResponse
    {
        $price_rule = new UpdatePriceRuleAction(item_id: $id, data: $request->validated())->execute();

        return $this->responseSuccess('OK')
            ->setData(new PriceRuleResource($price_rule))
            ->apiResponse();
    }

    public function destroy(int $id): JsonResponse
    {
        abort_unless(new DeletePriceRuleAction()->execute($id), 404);

        return $this->responseWithSuccess(__('product_rules.item_delete_success'));
    }
}
