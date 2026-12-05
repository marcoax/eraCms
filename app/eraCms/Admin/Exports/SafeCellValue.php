<?php

namespace App\eraCms\Admin\Exports;

final class SafeCellValue
{
    /**
     * @var list<string>
     */
    private const FORMULA_PREFIXES = ['=', '+', '-', '@'];

    public static function isDangerous(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        return in_array($value[0], self::FORMULA_PREFIXES, true);
    }

    public static function forCsv(mixed $value): mixed
    {
        return self::isDangerous($value) ? "'".$value : $value;
    }
}
