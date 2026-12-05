<?php

namespace Tests\Feature\Domain\Website;

use App\eraCms\Domain\Store\Features as StoreFeatures;
use App\eraCms\Domain\Website\Capability;
use App\Models\Product;
use App\Models\ProductVariant;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CapabilityTest extends TestCase
{
    #[Test]
    public function a_switched_off_capability_is_disabled_while_others_are_on(): void
    {
        config(['eraCms.capabilities' => ['reserved-area' => true, 'store' => true, 'newsletter' => false, 'contact-form' => true]]);

        $this->assertFalse(Capability::Newsletter->enabled());
        $this->assertTrue(Capability::ContactForm->enabled());
    }

    #[Test]
    public function the_store_is_disabled_when_the_reserved_area_it_requires_is_off(): void
    {
        config(['eraCms.capabilities' => ['reserved-area' => false, 'store' => true, 'newsletter' => true, 'contact-form' => true]]);

        $this->assertTrue(Capability::Store->configured());
        $this->assertFalse(Capability::Store->enabled());
        $this->assertFalse(StoreFeatures::isStoreEnabled());
    }

    /**
     * Admin is outside the Capabilities: its inventory fields follow the configured Store switch.
     *
     * @param  class-string<Product|ProductVariant>  $model
     */
    #[Test]
    #[TestWith([Product::class])]
    #[TestWith([ProductVariant::class])]
    public function the_admin_editor_keeps_the_inventory_fields_when_only_the_reserved_area_is_off(string $model): void
    {
        config(['eraCms.capabilities' => ['reserved-area' => false, 'store' => true, 'newsletter' => true, 'contact-form' => true]]);

        $this->assertArrayHasKey('quantity', new $model()->getFieldSpec());
    }

    #[Test]
    public function a_capability_missing_from_the_config_is_disabled(): void
    {
        config(['eraCms.capabilities' => ['reserved-area' => true]]);

        $this->assertFalse(Capability::ContactForm->enabled());
    }
}
