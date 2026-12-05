<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\StringHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StringFileSizeTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function sizes(): array
    {
        return [
            'an empty file' => [0, '0 B'],
            'bytes below the first threshold' => [512, '512 B'],
            'the kilobyte threshold itself' => [1024, '1 KB'],
            'a fractional amount of kilobytes' => [5000, '4.88 KB'],
            'the megabyte threshold itself' => [1048576, '1 MB'],
            'a fractional amount of megabytes' => [5242880, '5 MB'],
        ];
    }

    #[Test]
    #[DataProvider('sizes')]
    public function it_converts_a_size_into_its_largest_unit(int $size, string $expected)
    {
        $this->assertSame($expected, StringHelper::humanReadableFileSize($size));
    }

    #[Test]
    public function it_stops_at_the_largest_known_unit()
    {
        $this->assertSame('1024 PB', StringHelper::humanReadableFileSize(1024 ** 6));
    }

    #[Test]
    public function it_returns_a_dash_for_an_unknown_size()
    {
        $this->assertSame('—', StringHelper::humanReadableFileSize(null));
    }
}
