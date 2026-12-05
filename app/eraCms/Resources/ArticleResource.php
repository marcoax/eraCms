<?php

namespace App\eraCms\Resources;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * @property-read string|null $subtitle
 * @property-read string|null $abstract
 * @property-read string|null $seo_title
 * @property-read string|null $seo_description
 *
 * @mixin Article
 */
class ArticleResource extends JsonApiResource
{
    public array $relationships = [
        'children' => self::class,
    ];

    /**
     * Only served when the client asks for them with `?include=`.
     *
     * The controller's `published()` scope guards the primary resource only,
     * so unpublished articles are filtered out here as well: otherwise a draft
     * hidden behind a 404 on its own endpoint would still be served inside
     * `included`. The model relations stay unfiltered for the admin.
     *
     * @return array<string, \Closure>
     */
    public function toRelationships(Request $request): array
    {
        return [
            'children' => fn (Article $article): AnonymousResourceCollection => ArticleResource::collection(
                $article->children->where('is_active', 1)->values()
            ),
        ];
    }

    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'sub_title' => $this->subtitle,
            'abstract' => $this->abstract,
            'description' => $this->description,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'parent_id' => $this->parent_id,
            'slug' => $this->slug,
            'doc' => $this->doc ? $this->getDocUrl() : null,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
