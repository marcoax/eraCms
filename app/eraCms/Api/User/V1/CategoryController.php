<?php

namespace App\eraCms\Api\User\V1;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends BaseApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        // Sorted in PHP, not in SQL: `title` is translated, so the column on
        // `categories` holds the shadow value and ordering by it is meaningless.
        $categories = Category::query()
            ->publishedTranslated()
            ->with($this->includesFor(CategoryResource::class, $request))
            ->get()
            ->sortBy('title');

        return CategoryResource::collection($categories)
            ->additional(['meta' => $this->localeMeta()]);
    }

    public function show(string $slug): CategoryResource
    {
        $category = Category::query()
            ->publishedTranslated()
            ->whereTranslation('slug', $slug, app()->getLocale())
            ->firstOrFail();

        return (new CategoryResource($category))
            ->additional(['meta' => $this->localeMeta()]);
    }
}
