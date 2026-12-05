<?php

namespace App\eraCms\Domain\Admin\Resource;

use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AdminUser
 */
class AdminAdminUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'first_name' => $this->first_name,
            'last_name' => (string) $this->last_name,
            'email' => $this->email,
            'locale' => $this->locale,
            'is_active' => $this->is_active,
            'role' => $this->roles->pluck('id'),
        ];
    }
}
