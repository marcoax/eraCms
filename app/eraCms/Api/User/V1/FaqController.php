<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FaqController extends BaseApiController
{
    use JsonApiResponse;

    public function index(Request $request): AnonymousResourceCollection
    {
        return FaqResource::collection($this->paginate(
            Faq::query()
                ->publicListing(),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): FaqResource
    {
        return (new FaqResource(Faq::query()->publishedTranslated()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
