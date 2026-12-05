<?php

namespace App\eraCms\Domain\Block\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BlockCollection extends ResourceCollection
{
    /**
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => BlockResource::collection($this),
            'links' => [
                'self' => 'link-value',
            ],
        ];
    }
}
