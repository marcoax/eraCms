<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\StringHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StringContentPartTest extends TestCase
{
    #[Test]
    public function it_splits_the_content_on_the_pagebreak_marker()
    {
        $this->assertEquals(
            ['intro', 'body'],
            StringHelper::contentParts('intro<!-- pagebreak -->body')
        );
    }

    #[Test]
    public function it_splits_the_content_on_the_paragraph_wrapped_marker()
    {
        $this->assertEquals(
            ['<p>intro</p>', '<p>body</p>'],
            StringHelper::contentParts('<p>intro</p><p><!-- pagebreak --></p><p>body</p>')
        );
    }

    #[Test]
    public function it_splits_the_content_on_every_marker()
    {
        $this->assertEquals(
            ['one', 'two', 'three'],
            StringHelper::contentParts('one<!-- pagebreak -->two<!-- pagebreak -->three')
        );
    }

    #[Test]
    public function it_returns_the_whole_content_when_the_marker_is_missing()
    {
        $this->assertEquals(['plain text'], StringHelper::contentParts('plain text'));
    }

    #[Test]
    public function it_returns_a_single_empty_chunk_for_an_empty_text()
    {
        $this->assertEquals([''], StringHelper::contentParts(null));
    }
}
