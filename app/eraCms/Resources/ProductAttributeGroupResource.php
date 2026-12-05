<?php

namespace App\eraCms\Resources;

use App\Models\ProductAttributeGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductAttributeGroup
 */
class ProductAttributeGroupResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sort' => $this->sort,
            'attributes' => ProductAttributeResource::collection($this->values),
        ];
    }
}
