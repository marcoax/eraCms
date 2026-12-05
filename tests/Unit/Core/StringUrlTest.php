<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\StringHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StringUrlTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string}>
     */
    public static function urls(): array
    {
        return [
            'plain protocol' => ['http://www.magutti.com', 'magutti.com'],
            'secure protocol' => ['https://magutti.com', 'magutti.com'],
            'secure protocol and www' => ['https://www.magutti.com', 'magutti.com'],
            'missing url' => [null, ''],
        ];
    }

    #[Test]
    #[DataProvider('urls')]
    public function it_strips_the_protocol_and_the_www_prefix(?string $url, string $prettyUrl): void
    {
        $this->assertSame($prettyUrl, StringHelper::prettyUrl(url: $url));
    }
}
