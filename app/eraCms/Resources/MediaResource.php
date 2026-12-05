<?php

namespace App\eraCms\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for media.
 *
 * An included resource travels multiplied — ten news with `?include=imageMedia`
 * carry ten media — so it exposes the file and its texts, nothing else. It
 * declares no relationships: `included` stops at the first level.
 *
 * @property-read string|null $alt
 * @property-read string|null $title
 * @property-read string|null $description
 * @property-read string|null $collection_name
 *
 * @mixin Media
 */
class MediaResource extends JsonApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'url' => $this->url(),
            'alt' => $this->alt,
            'title' => $this->title,
            'description' => $this->description,
            'collection_name' => $this->collection_name,
        ];
    }
}
