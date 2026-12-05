<?php

namespace Tests\Feature\Component;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PageBodyComponentTest extends TestCase
{
    #[Test]
    public function it_renders_a_description_without_any_marker_unchanged(): void
    {
        $this->assertSame(
            '<p>alpha</p>',
            $this->renderBody('<p>alpha</p>')
        );
    }

    #[Test]
    public function it_renders_every_chunk_once_in_source_order(): void
    {
        $this->assertSame(
            '<p>alpha</p><p>beta</p>',
            $this->renderBody('<p>alpha</p><!-- pagebreak --><p>beta</p>')
        );
    }

    #[Test]
    public function it_renders_every_chunk_of_a_multiple_pagebreak_description(): void
    {
        $this->assertSame(
            '<p>alpha</p><p>beta</p><p>gamma</p>',
            $this->renderBody('<p>alpha</p><!-- pagebreak --><p>beta</p><!-- pagebreak --><p>gamma</p>')
        );
    }

    #[Test]
    public function it_recognises_the_marker_wrapped_in_a_paragraph(): void
    {
        $this->assertSame(
            '<p>alpha</p><p>beta</p>',
            $this->renderBody('<p>alpha</p><p><!-- pagebreak --></p><p>beta</p>')
        );
    }

    /**
     * Renders the component and strips the whitespace the Blade loop adds between chunks.
     */
    private function renderBody(string $description): string
    {
        $html = (string) view('components.website.partials.page-body', ['description' => $description])->render();

        return trim(preg_replace('/>\s+</', '><', $html));
    }
}
