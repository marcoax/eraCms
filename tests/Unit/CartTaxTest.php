<?php

namespace Tests\Unit;

use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Domain\Store\Support\TaxHelper;
use App\Models\Address;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\CartHelper;
use Tests\Support\ProductHelper;
use Tests\TestCase;

class CartTaxTest extends TestCase
{
    use CartHelper;
    use ProductHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cart = StoreHelper::cartCreate();
        $this->addProductToCart(); // 60 euro
    }

    #[Test]
    public function flat_tax_amount()
    {
        config()->set('eraCms.store.vat.provider', 'flat');
        config()->set('eraCms.store.vat.percentage', '23');
        config()->set('eraCms.store.vat.apply', true);

        $product = $this->createProduct(['price' => 20.25]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);

        $this->assertEquals(23.12, $this->cart->quote()->tax);
        $this->assertEquals(123.62, $this->cart->quote()->total);
    }

    #[Test]
    public function tax_amount_by_country()
    {
        config()->set('eraCms.store.vat.provider', 'by_country');
        config()->set('eraCms.store.vat.apply', true);

        $product = $this->createProduct(['price' => 20.25]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);

        $user = User::factory()->create();
        $country = Country::firstOrCreate(['name' => 'Italy', 'iso_code' => 'it']);
        $country->update(['vat' => 23]);
        $address = Address::factory()->create(['country_id' => $country->id, 'user_id' => $user->id]);

        $this->cart->updateCartAddress('shipping_address_id', $address->id);
        $this->assertEquals(23.12, $this->cart->quote()->tax);
        $this->assertEquals(123.62, $this->cart->quote()->total);
    }

    #[Test]
    public function tax_are_not_applied_when_disabled_in_config()
    {
        config()->set('eraCms.store.vat.apply', false);
        $this->assertEquals(0, $this->cart->quote()->tax);
    }

    #[Test]
    public function unbound_tax_from_total()
    {
        $amount_with_tax = 24.6;
        $tax_percentage = 23;

        $this->assertEquals(20, TaxHelper::unboundTax($amount_with_tax, $tax_percentage));
    }

    #[Test]
    public function extract_tax_from_total()
    {
        $amount_with_tax = 24.6;
        $tax_percentage = 23;

        $this->assertEquals(4.6, TaxHelper::extractTax($amount_with_tax, $tax_percentage));
    }
}
