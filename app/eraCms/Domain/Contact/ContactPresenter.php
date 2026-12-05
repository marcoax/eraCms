<?php

namespace App\eraCms\Domain\Contact;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait ContactPresenter
{
    public function fullName(): Attribute
    {
        return new Attribute(
            get: fn ($value, $attributes) => $attributes['name'].' '.$attributes['surname']
        );
    }
}
