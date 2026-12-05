<?php

namespace App\eraCms\Resources;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for faqs.
 *
 * `type` and `id` are derived by the framework; member names stay snake_case,
 * the same declared deviation news makes.
 *
 * `slug` is declared here because Faq keeps it in `$sluggable` rather than in
 * `$translatedAttributes`, so it is resolved dynamically on the translation.
 *
 * @property-read string|null $slug
 *
 * @mixin Faq
 */
class FaqResource extends JsonApiResource
{
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'slug' => $this->slug,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
