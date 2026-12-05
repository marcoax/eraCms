<?php

namespace App\eraCms\Domain\Admin\Resource;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class AdminProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,

            'category_id' => $this->category_id,
            'title' => (string) $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'video' => $this->video,
            'slug' => $this->slug,
            'sort' => $this->sort,
            'is_active' => $this->is_active,
            'permalink' => $this->permalink,
            'tag' => $this->tags->pluck('id'),
        ];
    }
}
