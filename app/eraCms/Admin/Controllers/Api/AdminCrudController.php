<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Admin\AdminFormFieldsProcessor;
use App\eraCms\Admin\Helpers\HasModelReplicator;
use App\eraCms\Admin\Requests\AdminCrudFormRequest;
use App\eraCms\Api\Support\AdminCrudResolveResource;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Tools\ErrorCodes;
use Illuminate\Http\JsonResponse;

class AdminCrudController
{
    use AdminCrudResolveResource;
    use HasModelReplicator;
    use JsonApiResponse;

    protected $request;

    public function create(AdminCrudFormRequest $request, string $model): JsonResponse
    {
        $this->request = $request;
        $item = getAdminModelFromString($model);
        (new AdminFormFieldsProcessor($request))->requestFieldHandler($item);
        $this->setData($item)->responseSuccess();

        return $this->apiResponse();
    }

    public function update(AdminCrudFormRequest $request, string $model, int|string $id): JsonResponse
    {
        $this->request = $request;
        $item = getAdminModelFromString($model)->newQuery()->find($id);
        if ($item === null) {
            return $this->recordNotFound();
        }
        (new AdminFormFieldsProcessor($request))->requestFieldHandler(model: $item);

        $data = $this->getResource(model: $model, data: $item);
        $this->setData(data: $data)->responseSuccess();

        return $this->apiResponse();
    }

    public function edit(string $model, int|string $id): JsonResponse
    {
        $item = getModelFromString($model)::find($id);
        if ($item === null) {
            return $this->recordNotFound();
        }
        $data = $this->getResource(model: $model, data: $item);
        $this->setData(data: $data)->responseSuccess();

        return $this->apiResponse();
    }

    public function duplicate(string $model, int|string $id): JsonResponse
    {
        $original = getModelFromString($model)->newQuery()->findOrFail($id);

        $uniqueFields = $this->getCloneExemptAttributes($original);

        $clone = $original->replicate($uniqueFields);

        $this->cloneRelations($original, $clone, $uniqueFields);

        $data = $this->getResource(model: $model, data: $clone);
        $this->setData(data: $data)->responseSuccess();

        return $this->apiResponse();
    }

    private function recordNotFound(): JsonResponse
    {
        return $this->responseNotFound(__('api.errors.item_not_found'), ErrorCodes::DataNotFound)
            ->setHttpStatus(404)->apiResponse();
    }
}
