<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArticlesController extends BaseApiController
{
    use JsonApiResponse;

    public function index(Request $request): AnonymousResourceCollection
    {
        return ArticleResource::collection($this->paginate(
            Article::query()
                ->publicListing()
                ->with($this->includesFor(ArticleResource::class, $request)),
            $request,
        ))->additional(['meta' => $this->localeMeta()]);
    }

    public function show(Request $request, int $id): ArticleResource
    {
        return (new ArticleResource(
            Article::query()
                ->publishedTranslated()
                ->with($this->includesFor(ArticleResource::class, $request))
                ->findOrFail($id)
        ))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
