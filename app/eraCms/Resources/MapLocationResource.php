<?php

namespace App\eraCms\Resources;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Location
 */
class MapLocationResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        JsonResource::withoutWrapping();

        return [

            $this->title,
            $this->lat,
            $this->lng,
            '',
            $this->getMapInfo(),
        ];
    }
}
