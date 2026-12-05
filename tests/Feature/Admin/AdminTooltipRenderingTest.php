<?php

namespace Tests\Feature\Admin;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminTooltipRenderingTest extends TestCase
{
    #[Test]
    public function action_tooltips_preserve_the_link_attributes_and_escape_the_label(): void
    {
        $html = Blade::render(
            '<x-admin.buttons.button type="edit" icon="edit" :title="$title" href="/edit/42" id="edit-42" class="btn-info" />',
            ['title' => 'Edit "quoted" <item>']
        );
        $xpath = $this->xpath($html);
        $link = $xpath->query('//admin-tooltip/a')->item(0);

        $this->assertSame('Edit "quoted" <item>', $xpath->evaluate('string(//admin-tooltip/@text)'));
        $this->assertSame('/edit/42', $link->getAttribute('href'));
        $this->assertSame('edit-42', $link->getAttribute('id'));
        $this->assertSame('edit-item', $link->getAttribute('data-role'));
        $this->assertSame('Edit "quoted" <item>', $link->getAttribute('aria-label'));
        $this->assertContains('btn-info', explode(' ', $link->getAttribute('class')));
        $this->assertFalse($link->hasAttribute('title'));
        $this->assertFalse($link->hasAttribute('data-bs-toggle'));
        $this->assertSame(0, $xpath->query('//item')->length);
    }

    #[Test]
    public function an_action_without_a_title_stays_an_ordinary_link(): void
    {
        $xpath = $this->xpath(Blade::render('<x-admin.buttons.button type="edit" icon="edit" href="/edit/42" />'));

        $this->assertSame(0, $xpath->query('//admin-tooltip')->length);
        $this->assertSame('/edit/42', $xpath->evaluate('string(//a/@href)'));
    }

    #[Test]
    public function media_delete_tooltips_preserve_the_field_and_locale_identifiers(): void
    {
        $xpath = $this->xpath(view('admin.inputs.delete_button', ['key' => 'image', 'id' => 42, 'locale' => 'it'])->render());
        $link = $xpath->query('//admin-tooltip/a')->item(0);

        $this->assertSame(trans('admin.message.delete_item'), $xpath->evaluate('string(//admin-tooltip/@text)'));
        $this->assertSame('delete-image-42', $link->getAttribute('id'));
        $this->assertSame('it', $link->getAttribute('data-locale'));
        $this->assertTrue($link->hasAttribute('data-delete-image'));
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
