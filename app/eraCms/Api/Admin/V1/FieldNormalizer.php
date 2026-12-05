<?php

namespace App\eraCms\Api\Admin\V1;

use DateTimeInterface;
use Illuminate\Support\Carbon;

class FieldNormalizer
{
    /**
     * The JSON Schema of what each normalizer serves, for the Admin API documentation.
     * Every value may be null: a Translated Field missing in the negotiated language is.
     *
     * @var array<string, array<string, mixed>>
     */
    private const array SCHEMAS = [
        'boolean' => ['type' => ['boolean', 'null']],
        'date' => ['type' => ['string', 'null'], 'format' => 'date'],
        'number' => ['type' => ['number', 'null']],
        'text' => ['type' => ['string', 'null']],
        'json' => [],
        'timestamp' => ['type' => ['string', 'null'], 'format' => 'date-time'],
    ];

    /**
     * The JSON Schema of the values a configured normalizer serves; an empty schema
     * (any value) for a normalizer of another class, or none, which keeps the model value.
     *
     * @return array<string, mixed>
     */
    public static function schemaFor(mixed $normalizer): array
    {
        if (is_array($normalizer) && ($normalizer[0] ?? null) === self::class && is_string($normalizer[1] ?? null)) {
            return self::SCHEMAS[$normalizer[1]] ?? [];
        }

        return [];
    }

    public static function boolean(mixed $value): bool
    {
        return (bool) $value;
    }

    public static function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return ($value instanceof DateTimeInterface ? $value : Carbon::parse($value))->format('Y-m-d');
    }

    public static function number(mixed $value): int|float|null
    {
        return is_numeric($value) ? $value + 0 : null;
    }

    public static function text(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    public static function json(mixed $value): mixed
    {
        return is_string($value) ? json_decode($value) : $value;
    }

    public static function timestamp(mixed $value): ?string
    {
        return $value === null ? null : Carbon::parse($value)->toISOString();
    }
}
