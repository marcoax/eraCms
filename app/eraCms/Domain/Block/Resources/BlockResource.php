<?php

namespace App\eraCms\Domain\Block\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlockResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $attributes = parent::attributesToArray($request);
        $attributes['image_url'] = $this->imageMedia?->preview_thumb;

        return array_merge($attributes, $this->translatables);
    }
}
