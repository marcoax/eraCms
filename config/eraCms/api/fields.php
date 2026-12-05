<?php

use App\eraCms\Api\Admin\V1\FieldNormalizer;

return [
    // Keys are the form objects' serialized `type`; unmapped types retain their model value.
    'normalizers' => [
        'boolean' => [FieldNormalizer::class, 'boolean'],
        'date' => [FieldNormalizer::class, 'date'],
        'number' => [FieldNormalizer::class, 'number'],
        'integer' => [FieldNormalizer::class, 'number'],
        'string' => [FieldNormalizer::class, 'text'],
        'text' => [FieldNormalizer::class, 'text'],
        'email' => [FieldNormalizer::class, 'text'],
        'color' => [FieldNormalizer::class, 'text'],
        'select' => [FieldNormalizer::class, 'text'],
        'time' => [FieldNormalizer::class, 'text'],
        'json' => [FieldNormalizer::class, 'json'],
    ],
];
