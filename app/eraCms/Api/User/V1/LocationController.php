<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return LocationResource::collection($this->paginate(
            Location::query()
                ->publicListing(),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): LocationResource
    {
        return (new LocationResource(Location::query()->publishedTranslated()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
