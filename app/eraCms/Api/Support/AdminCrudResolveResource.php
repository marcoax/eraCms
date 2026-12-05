<?php

namespace App\eraCms\Api\Support;

use App\eraCms\Domain\Admin\Resource\AdminBaseResource;
use Illuminate\Support\Str;

trait AdminCrudResolveResource
{
    /**
     * @return string
     */
    public function resolveResourceClassNamespace(string $model)
    {
        $namespace = config('eraCms.admin.option.crud-resource');

        return $namespace.'Admin'.ucfirst(Str::camel($model)).'Resource';
    }

    public function resourceClassExist(string $model): bool
    {
        return class_exists($this->resolveResourceClassNamespace(model: $model));
    }

    public function getResource(string $model, $data)
    {
        if ($this->resourceClassExist(model: $model)) {
            $resourceClass = $this->resolveResourceClassNamespace($model);

            return new $resourceClass($data);
        }

        return new AdminBaseResource($data);
    }
}
