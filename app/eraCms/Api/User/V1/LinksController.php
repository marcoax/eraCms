<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Resources\LinksResource;
use App\Models\Links;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LinksController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return LinksResource::collection($this->paginate(
            Links::query()
                ->publicListing(),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): LinksResource
    {
        return (new LinksResource(Links::query()->publishedTranslated()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
