<?php

namespace App\eraCms\Domain\Admin\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->value,
            'title' => (string) $this->title,
        ];
    }
}
