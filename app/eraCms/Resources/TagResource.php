<?php

namespace App\eraCms\Resources;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * @mixin Tag
 */
class TagResource extends JsonApiResource
{
    public function toAttributes(Request $request): array
    {
        return [
            'title' => (string) $this->title,
            'slug' => $this->slug,
        ];
    }
}
