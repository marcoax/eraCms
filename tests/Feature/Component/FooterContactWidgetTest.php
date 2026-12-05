<?php

namespace Tests\Feature\Component;

use App\eraCms\Website\Facades\EraFeatures;
use App\View\Components\Website\Widgets\FooterContact;
use Illuminate\View\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FooterContactWidgetTest extends TestCase
{
    #[Test]
    public function it_renders_nothing_when_the_feature_is_disabled(): void
    {
        EraFeatures::shouldReceive('hasFooterContact')->once()->andReturnFalse();

        $this->assertSame('', (new FooterContact)->render());
    }

    #[Test]
    public function it_renders_the_widget_when_the_feature_is_enabled(): void
    {
        EraFeatures::shouldReceive('hasFooterContact')->once()->andReturnTrue();

        $this->assertInstanceOf(View::class, (new FooterContact)->render());
    }

    #[Test]
    public function the_footer_hides_the_widget_when_the_feature_is_disabled(): void
    {
        EraFeatures::shouldReceive('hasFooterContact')->once()->andReturnFalse();

        $this->blade('<x-website.widgets.footer_contact></x-website.widgets.footer_contact>')
            ->assertDontSee('footer-tabs', false);
    }
}
