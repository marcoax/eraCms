<?php

namespace Tests\Unit\Api\Admin;

use App\eraCms\Api\Admin\V1\FieldNormalizer;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FieldNormalizerTest extends TestCase
{
    #[Test]
    #[DataProvider('values')]
    public function normalizes_fieldspec_values_without_losing_nulls_or_html(string $normalizer, mixed $value, mixed $expected): void
    {
        $this->assertSame($expected, FieldNormalizer::$normalizer($value));
    }

    public static function values(): array
    {
        return [
            'checked' => ['boolean', '1', true],
            'unchecked' => ['boolean', '0', false],
            'calendar string' => ['date', '2026-09-08', '2026-09-08'],
            'calendar cast preserves day' => ['date', Carbon::parse('2026-09-08', 'Europe/Rome'), '2026-09-08'],
            'null date' => ['date', null, null],
            'empty date' => ['date', '', null],
            'integer' => ['number', '12', 12],
            'decimal' => ['number', '12.5', 12.5],
            'native integer' => ['number', 12, 12],
            'native float' => ['number', 12.5, 12.5],
            'nonnumeric number' => ['number', 'abc', null],
            'leading numeric garbage' => ['number', '12abc', null],
            'whitespace number' => ['number', ' ', null],
            'boolean is not a number' => ['number', true, null],
            'null number' => ['number', null, null],
            'empty number' => ['number', '', null],
            'raw html' => ['text', '<p>Unchanged</p>', '<p>Unchanged</p>'],
            'string scalar' => ['text', 12, '12'],
            'null text' => ['text', null, null],
            'decoded list' => ['json', '[1,true]', [1, true]],
            'null json' => ['json', null, null],
            'malformed json' => ['json', '{', null],
            'already decoded' => ['json', ['a' => 1], ['a' => 1]],
            'timestamp' => ['timestamp', '2026-09-08T12:30:00+02:00', '2026-09-08T10:30:00.000000Z'],
            'null timestamp' => ['timestamp', null, null],
        ];
    }

    #[Test]
    public function json_objects_are_not_flattened_to_lists(): void
    {
        $this->assertSame('{"enabled":true}', json_encode(FieldNormalizer::json('{"enabled":true}')));
    }
}
