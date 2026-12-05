<?php

namespace Tests\Support;

use App\eraCms\Domain\Store\Contracts\ShippingRate;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Domain\Store\Shipping\ShippingModuleRegistry;
use App\Models\PaymentMethod;
use App\Models\ShipmentMethod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

trait CartHelper
{
    public function createCartWithCustomer($attributes = [])
    {
        $this->createUserAndLog();

        return StoreHelper::cartCreate();
    }

    /**
     * Helper method to add product to cart.
     *
     * @return void
     */
    private function addProductToCart()
    {
        $product = $this->createProduct(['price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1]);
    }

    /**
     * Helper method to add product variant to cart.
     *
     * @return void
     */
    private function addProductVariantToCart()
    {
        $product = $this->createProduct(['price' => 20]);

        $product->variants()->create(['price' => 10, 'is_active' => 1, 'quantity' => 10]);
        $product->variants()->create(['price' => 15, 'is_active' => 1, 'quantity' => 10]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1, 'product_variant_id' => 1]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 1, 'product_variant_id' => 2]);
    }

    /**
     * Helper method to create a shipping method.
     */
    private function createShippingMethod(array $data = []): Model|Collection
    {
        return ShipmentMethod::factory()->create($data);
    }

    /**
     * Registers a controlled shipping module under the given id, for methods created with `['module' => $id]`.
     */
    private function registerShippingModule(string $id, ShippingRate $module): void
    {
        app(ShippingModuleRegistry::class)->register($id, $id, $module);
    }

    /**
     * Helper method to create a payment method.
     */
    private function createPaymentMethod(array $data = []): Model|Collection
    {
        return PaymentMethod::factory()->create($data);
    }

    private function createCartItemWithMeta($meta_info = [])
    {
        $product = $this->createProduct(['price' => 20]);
        $meta = (! empty($meta_info)) ? json_encode($meta_info) : json_encode(['table' => '1', 'model' => 'my_model']);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2, 'meta' => $meta]);
    }

    private function createCartItemWithOutMeta()
    {
        $product = $this->createProduct(['price' => 20]);
        StoreHelper::cartItemAdd(['product_id' => $product->id, 'quantity' => 2]);
    }
}
