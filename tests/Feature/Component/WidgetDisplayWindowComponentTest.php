<?php

namespace Tests\Feature\Component;

use App\eraCms\Domain\Store\View\Components\MinOrderAmountBannerComponent;
use App\eraCms\Domain\Store\View\Components\ShopBannerComponent;
use App\Models\Widget;
use App\View\Components\Website\Ui\Modal;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WidgetDisplayWindowComponentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::store('file')->flush();
        Carbon::setTestNow('2026-07-30 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function startRequestSession(): void
    {
        $this->startSession();
        request()->setLaravelSession($this->app['session']->driver());
    }

    private function sessionTag(Widget $widget): string
    {
        return config('app.name').'_'.$widget->code;
    }

    #[Test]
    public function promo_popup_does_not_show_outside_its_display_window(): void
    {
        $this->startRequestSession();
        $widget = Widget::factory()->create([
            'code' => 'modal-promo',
            'is_active' => 1,
            'is_one_time' => 0,
            'date_start' => '2026-08-01',
        ]);

        $this->assertFalse((new Modal($widget))->show());
    }

    #[Test]
    public function promo_popup_shows_inside_its_display_window(): void
    {
        $this->startRequestSession();
        $widget = Widget::factory()->create([
            'code' => 'modal-promo',
            'is_active' => 1,
            'is_one_time' => 0,
            'date_start' => '2026-07-01',
            'date_end' => '2026-08-31',
        ]);

        $this->assertTrue((new Modal($widget))->show());
    }

    #[Test]
    public function promo_popup_outside_its_display_window_does_not_consume_the_session_token(): void
    {
        $this->startRequestSession();
        $widget = Widget::factory()->create([
            'code' => 'modal-promo',
            'is_active' => 1,
            'is_one_time' => 1,
            'date_start' => '2026-08-01',
        ]);

        $this->assertFalse((new Modal($widget))->show());
        $this->assertFalse(session()->has($this->sessionTag($widget)));

        Carbon::setTestNow('2026-08-02 10:00:00');

        $this->assertTrue((new Modal($widget))->show());
    }

    #[Test]
    public function shop_banner_does_not_show_outside_its_display_window(): void
    {
        config()->set('eraCms.store.features', ['shop_banner']);
        Widget::factory()->create([
            'code' => ShopBannerComponent::SHOP_BANNER_SLUG,
            'is_active' => 1,
            'date_end' => '2026-07-28',
        ]);

        $this->assertFalse((new ShopBannerComponent)->show());
    }

    #[Test]
    public function shop_banner_shows_inside_its_display_window(): void
    {
        config()->set('eraCms.store.features', ['shop_banner']);
        Widget::factory()->create([
            'code' => ShopBannerComponent::SHOP_BANNER_SLUG,
            'is_active' => 1,
            'date_end' => '2026-08-31',
        ]);

        $this->assertTrue((new ShopBannerComponent)->show());
    }

    #[Test]
    public function shop_banner_does_not_show_without_its_widget(): void
    {
        config()->set('eraCms.store.features', ['shop_banner']);

        $this->assertFalse((new ShopBannerComponent)->show());
    }

    #[Test]
    public function min_order_amount_banner_does_not_show_outside_its_display_window(): void
    {
        config()->set('eraCms.store.has_min_order_amount', true);
        Widget::factory()->create([
            'code' => MinOrderAmountBannerComponent::BANNER_SLUG,
            'is_active' => 1,
            'date_end' => '2026-07-28',
        ]);

        $this->assertFalse((new MinOrderAmountBannerComponent)->show());
    }

    #[Test]
    public function min_order_amount_banner_shows_inside_its_display_window(): void
    {
        config()->set('eraCms.store.has_min_order_amount', true);
        Widget::factory()->create([
            'code' => MinOrderAmountBannerComponent::BANNER_SLUG,
            'is_active' => 1,
            'date_start' => '2026-07-01',
        ]);

        $this->assertTrue((new MinOrderAmountBannerComponent)->show());
    }
}
