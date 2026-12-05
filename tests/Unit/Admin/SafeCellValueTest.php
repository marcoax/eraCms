<?php

namespace Tests\Unit\Admin;

use App\eraCms\Admin\Exports\SafeCellValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SafeCellValueTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function formulaProvider(): array
    {
        return [
            'equals' => ['=1+1'],
            'plus' => ['+1+1'],
            'minus' => ['-1+1'],
            'at' => ['@SUM(A1)'],
            'equals with a command' => ['=cmd|\' /c calc\'!A0'],
            'negative integer text' => ['-15'],
            'negative decimal text' => ['-0.5'],
            'negative exponent text' => ['-1.2e3'],
            'positive signed integer text' => ['+15'],
        ];
    }

    #[Test]
    #[DataProvider('formulaProvider')]
    public function a_dangerous_value_is_prefixed_for_csv(string $value): void
    {
        $this->assertSame("'".$value, SafeCellValue::forCsv($value));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function harmlessProvider(): array
    {
        return [
            'plain text' => ['Mario Rossi'],
            'text containing an equals sign' => ['a=b'],
            'integer' => [15],
            'float' => [-15.5],
            'null' => [null],
            'empty string' => [''],
        ];
    }

    #[Test]
    #[DataProvider('harmlessProvider')]
    public function a_harmless_value_passes_through_csv_untouched(mixed $value): void
    {
        $this->assertSame($value, SafeCellValue::forCsv($value));
    }
}
