<?php

namespace App\eraCms\Resources;

use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for news.
 *
 * `type` and `id` are derived by the framework; member names stay snake_case,
 * a declared deviation from the camelCase recommendation.
 *
 * The publication date goes through `DatePresenter::isoDate()` on the model (R10): a
 * resource serialises, it does not derive. The helper used to live here as a
 * private method, which put the computation on the wrong side of the boundary
 * and left every future resource to copy it.
 *
 * @property-read string|null $subtitle
 * @property-read string|null $seo_title
 * @property-read string|null $seo_description
 *
 * @mixin News
 */
class NewsResource extends JsonApiResource
{
    /**
     * Only served when the client asks for them with `?include=`.
     */
    public array $relationships = [
        'tags' => TagResource::class,
        'imageMedia' => MediaResource::class,
    ];

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'slug' => $this->slug,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'published_at' => $this->isoDate('published_at'),
            'video' => $this->video,
            'doc' => $this->doc ? $this->getDocUrl() : null,
            'abstract' => $this->abstract,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'link' => $this->link,
            'is_active' => (bool) $this->is_active,
            'sort' => $this->sort,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
