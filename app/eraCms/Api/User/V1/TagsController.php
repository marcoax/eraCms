<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TagsController extends BaseApiController
{
    use JsonApiResponse;

    public function index(?string $relation = null): AnonymousResourceCollection
    {
        abort_if($relation !== null && ! in_array($relation, Tag::TAGGABLE_RELATIONS, true), 404);

        $tags = Tag::query()->when($relation, function (Builder $query, string $relation) {
            $query->whereHas($relation);
        })->get()->sortBy('title');

        return TagResource::collection($tags);

    }
}
