<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NewsController extends BaseApiController
{
    use JsonApiResponse;

    public function index(Request $request): AnonymousResourceCollection
    {
        return NewsResource::collection($this->paginate(
            News::query()
                ->publishedTranslated()
                ->with($this->includesFor(NewsResource::class, $request))
                ->orderByDesc('published_at')
                ->orderByDesc('id'),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(int $id): NewsResource
    {
        return (new NewsResource(News::query()->publishedTranslated()->findOrFail($id)))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
