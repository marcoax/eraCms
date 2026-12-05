<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\StringHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StringTruncateTest extends TestCase
{
    #[Test]
    public function it_leaves_a_text_shorter_than_the_width_untouched()
    {
        $this->assertSame('Ciao', StringHelper::truncate('Ciao', 10));
    }

    #[Test]
    public function it_cuts_a_text_longer_than_the_width_and_appends_the_separator()
    {
        $this->assertSame('Questa frase è...', StringHelper::truncate('Questa frase è lunga', 14));
    }

    #[Test]
    public function it_counts_accented_characters_as_one_character()
    {
        $this->assertSame('perché però', StringHelper::truncate('perché però', 11));
    }
}
