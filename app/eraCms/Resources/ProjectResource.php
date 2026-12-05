<?php

namespace App\eraCms\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * @mixin Project
 */
class ProjectResource extends JsonApiResource
{
    public array $relationships = [
        'tags' => TagResource::class,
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
            'abstract' => $this->abstract,
            'slug' => $this->slug,
            'permalink' => $this->permalink,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'video' => $this->video,
            'doc' => $this->doc ? $this->getDocUrl() : null,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
            'sort' => $this->sort,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
