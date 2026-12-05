<?php

namespace App\eraCms\Domain\Admin;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait AdminUserPresenter
{
    public function fullName(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attributes) => $attributes['first_name'].' '.$attributes['last_name']
        );
    }

    /**
     * @return Attribute<string, never>
     */
    public function initials(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attributes) => Str::upper(
                Str::substr($attributes['first_name'] ?? '', 0, 1).Str::substr($attributes['last_name'] ?? '', 0, 1)
            )
        );
    }
}
