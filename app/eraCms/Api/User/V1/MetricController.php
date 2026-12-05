<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Resources\MetricResource;
use App\Models\Metric;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MetricController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return MetricResource::collection($this->paginate(
            Metric::query()
                ->publicListing(),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): MetricResource
    {
        return (new MetricResource(Metric::query()->publishedTranslated()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
