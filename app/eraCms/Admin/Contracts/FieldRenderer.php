<?php

namespace App\eraCms\Admin\Contracts;

interface FieldRenderer
{
    /**
     * @param  array<string, mixed>  $property  the field spec entry
     */
    public function renderField(array $property, string $key, mixed $value = '', string $locale = ''): string;
}
