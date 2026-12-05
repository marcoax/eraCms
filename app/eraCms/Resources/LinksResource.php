<?php

namespace App\eraCms\Resources;

use App\Models\Links;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for links.
 *
 * `type` derives from the basename, and the model is already named in the
 * plural, so it stays `links` with no `toType()` override (R01).
 *
 * `links.description` is deliberately absent: the column exists but is neither
 * in `$fillable` nor in the admin form, so nothing can write it. It is reported
 * as a suspected bug rather than frozen into a public contract.
 *
 * @mixin Links
 */
class LinksResource extends JsonApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'link' => $this->link,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
            'sort' => $this->sort,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
