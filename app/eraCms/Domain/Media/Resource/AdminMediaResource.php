<?php

namespace App\eraCms\Domain\Media\Resource;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read string|null $title
 *
 * @mixin Media
 */
class AdminMediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $fileName = (string) $this->file_name;

        return [
            'id' => $this->id,
            'title' => (string) $this->title,
            'file_name' => $fileName,
            'media_type' => (string) $this->collection_name,
            'media_category_id' => (int) $this->media_category_id,
            'category' => (string) $this->category,
            'file_ext' => (string) $this->file_ext,
            'icon' => (string) $this->file_ext,
            'url' => $this->resource->url(),
            'cover_image' => ($this->collection_name == 'images') ? era_image_url($fileName, ['h' => '150', 'c' => 'contain', 'q' => '60']) : '',
        ];
    }
}
