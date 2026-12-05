<?php

namespace Tests\Feature\Component;

use App\Models\Media;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DocumentListItemComponentTest extends TestCase
{
    #[Test]
    public function it_renders_a_download_link_for_a_gallery_document(): void
    {
        $document = new Media;
        $document->title = 'Price list';
        $document->file_name = 'price-list.pdf';

        $this->blade('<x-website.media.document-list-item :item="$item" />', ['item' => $document])
            ->assertSee('Price list')
            ->assertSee('price-list.pdf');
    }

    #[Test]
    public function the_badge_names_the_file_type(): void
    {
        $document = new Media;
        $document->title = 'Price list';
        $document->file_name = 'price-list.pdf';

        $this->blade('<x-website.media.document-list-item :item="$item" />', ['item' => $document])
            ->assertSeeInOrder(['document-list-item__badge', 'PDF', '</span>'], false)
            ->assertDontSee('fa-download', false);
    }

    #[Test]
    public function the_badge_falls_back_to_the_download_icon_without_an_extension(): void
    {
        $document = new Media;
        $document->title = 'Price list';
        $document->file_name = 'price-list';

        $this->blade('<x-website.media.document-list-item :item="$item" />', ['item' => $document])
            ->assertSee('fa-download', false);
    }

    #[Test]
    public function an_extension_of_zero_is_still_named_in_the_badge(): void
    {
        $document = new Media;
        $document->title = 'Report';
        $document->file_name = 'report.0';

        $this->blade('<x-website.media.document-list-item :item="$item" />', ['item' => $document])
            ->assertSeeInOrder(['document-list-item__badge', '0', '</span>'], false)
            ->assertDontSee('fa-download', false);
    }
}
