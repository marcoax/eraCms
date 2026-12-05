<?php

namespace App\eraCms\Domain\Store;

use App\eraCms\Domain\Product\ProductManager;
use App\eraCms\Domain\Product\ProductVariantManager;
use App\eraCms\Domain\Product\Repositories\ProductAttributeGroup\EloquentProductAttributeGroupRepository;
use App\eraCms\Domain\Product\Repositories\ProductAttributeGroup\ProductAttributeGroupRepositoryInterface;
use App\eraCms\Domain\Product\Repositories\ProductVariant\EloquentProductVariantRepository;
use App\eraCms\Domain\Product\Repository\ProductVariant\ProductVariantRepositoryInterface;
use App\eraCms\Domain\Product\Support\ProductCombinationGenerator;
use App\eraCms\Domain\Store\Shipping\ShippingModuleRegistry;
use App\eraCms\Domain\Store\Shipping\ShippingRateResolver;
use App\eraCms\Domain\Store\View\Components\AddressComponent;
use App\eraCms\Domain\Store\View\Components\AuthNavBannerComponent;
use App\eraCms\Domain\Store\View\Components\CartProductsWidget;
use App\eraCms\Domain\Store\View\Components\LineTotal;
use App\eraCms\Domain\Store\View\Components\MinOrderAmountBannerComponent;
use App\eraCms\Domain\Store\View\Components\OrderListComponent;
use App\eraCms\Domain\Store\View\Components\OrderPaymentComponent;
use App\eraCms\Domain\Store\View\Components\OrderShippingComponent;
use App\eraCms\Domain\Store\View\Components\PaymentFeeComponent;
use App\eraCms\Domain\Store\View\Components\PaymentMethodComponent;
use App\eraCms\Domain\Store\View\Components\ProductDisplayPrice;
use App\eraCms\Domain\Store\View\Components\ResumeComponent;
use App\eraCms\Domain\Store\View\Components\ShippingCostLabel;
use App\eraCms\Domain\Store\View\Components\ShippingMethodComponent;
use App\eraCms\Domain\Store\View\Components\ShopBannerComponent;
use App\View\Composers\CheckoutHeaderComposer;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class StoreServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->registerBladeClasses();
        $this->registerPublishable();
        $this->registerBindings();
        $this->registerFacades();
        $this->registerAliases();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'eracms_store');
        View::composer('eracms_store::cart.checkout_header', CheckoutHeaderComposer::class);

        $this->loadViewComponentsAs('eracms_store', [
            AddressComponent::class,
            CartProductsWidget::class,
            MinOrderAmountBannerComponent::class,
            ResumeComponent::class,
            LineTotal::class,
            OrderPaymentComponent::class,
            OrderShippingComponent::class,
            OrderListComponent::class,
            ShippingMethodComponent::class,
            ShopBannerComponent::class,
            PaymentMethodComponent::class,
            PaymentFeeComponent::class,
            ProductDisplayPrice::class,
            ShippingCostLabel::class,
            AuthNavBannerComponent::class,
        ]);

        $this->publishes([
            __DIR__.'resources/views' => resource_path('views/vendor/eracms_store'),
        ]);
    }

    protected function registerPublishable(): self
    {
        return $this;
    }

    protected function registerBladeClasses(): self
    {
        return $this;
    }

    private function registerFacades()
    {
        App::bind('StoreFeatures', function () {
            return new Features;
        });

        App::bind('ProductCombinationGenerator', function () {
            return new ProductCombinationGenerator;
        });

        App::bind('ProductManager', function () {
            return new ProductManager;
        });

        App::bind('ProductVariantManager', function () {
            return new ProductVariantManager(
                app(ProductVariantRepositoryInterface::class),
                app(ProductAttributeGroupRepositoryInterface::class),
            );
        });
    }

    private function registerAliases()
    {
        $loader = AliasLoader::getInstance();
        $loader->alias('ProductManager', \App\eraCms\Domain\Product\Facades\ProductManager::class);
        $loader->alias('ProductVariantManager', \App\eraCms\Domain\Product\Facades\ProductVariantManager::class);
        $loader->alias('ProductCombinationGenerator', \App\eraCms\Domain\Product\Facades\ProductCombinationGenerator::class);
    }

    private function registerBindings()
    {
        $this->app->singleton(ShippingModuleRegistry::class);
        $this->app->scoped(ShippingRateResolver::class);

        $this->app->bind(ProductVariantRepositoryInterface::class, EloquentProductVariantRepository::class);
        $this->app->bind(ProductAttributeGroupRepositoryInterface::class, EloquentProductAttributeGroupRepository::class);
    }
}
