<?php

namespace App\eraCms\Domain\Store\Support;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasMetaInfo
{
    public function metaDisplayLabel(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attribute) => collect(json_decode($attribute['meta'], true))->sortKeys(null, true)->values()->implode('<br>')
        );
    }

    public function exportDisplayLabel(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attribute) => collect(json_decode($attribute['meta'], true))->sortKeys(null, true)->values()->implode(' - ')
        );
    }
}
