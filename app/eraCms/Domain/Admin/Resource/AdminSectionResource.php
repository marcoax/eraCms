<?php

namespace App\eraCms\Domain\Admin\Resource;

use Illuminate\Http\Resources\Json\JsonResource;

class AdminSectionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => (string) $this->value,
            'title' => (string) $this->title,
        ];
    }
}
