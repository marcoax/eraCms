<?php

namespace App\eraCms\Admin\Dictionary;

enum GenderType: string
{
    case M = 'Male';
    case F = 'Female';
    case N = 'None';

    public static function toArray(): array
    {
        $array = [];
        foreach (self::cases() as $case) {
            $array[$case->name] = $case->value;
        }

        return $array;
    }
}
