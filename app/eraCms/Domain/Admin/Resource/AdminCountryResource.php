<?php

namespace App\eraCms\Domain\Admin\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminCountryResource extends JsonResource
{
    public function toArray(Request $request)
    {
        $attributes = parent::attributesToArray($request);

        return ($this->translatables) ? array_merge($attributes, $this->translatables) : $attributes;
    }
}
