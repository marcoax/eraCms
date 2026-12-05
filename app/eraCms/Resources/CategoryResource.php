<?php

namespace App\eraCms\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonApiResource
{
    /**
     * Only served when the client asks for them with `?include=`.
     * R13: the value is a Resource class, never a model.
     */
    public array $relationships = [
        'parent' => self::class,
    ];

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
        ];
    }
}
