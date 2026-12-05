<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\StringHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class StringWithoutTagsTest extends TestCase
{
    #[Test]
    #[TestWith(['Our<br>services', 'Our services'])]
    #[TestWith(['Our<br/><b>best</b> services', 'Our best services'])]
    #[TestWith(['<!-- note -->Services', 'Services'])]
    #[TestWith(['Foo <</b>/script>', 'Foo'])]
    #[TestWith(['<<!-- x -->b>Bold', 'Bold'])]
    public function it_removes_tags_and_keeps_the_words_apart(string $html, string $expected): void
    {
        $this->assertSame($expected, StringHelper::withoutTags($html));
    }

    #[Test]
    #[TestWith(['Save 10<20 units'])]
    #[TestWith(['Save 10 < 20 units'])]
    #[TestWith(['a <= b'])]
    public function it_keeps_a_literal_less_than_sign(string $text): void
    {
        $this->assertSame($text, StringHelper::withoutTags($text));
    }
}
