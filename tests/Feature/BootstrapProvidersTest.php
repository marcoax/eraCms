<?php

namespace Tests\Feature;

use App\eraCms\Admin\Decorators\AdminDecorator;
use App\eraCms\Admin\Providers\AdminListServiceProvider;
use App\eraCms\Domain\Store\StoreServiceProvider;
use App\eraCms\Providers\EraCmsServiceProvider;
use App\eraCms\Providers\SystemServiceProvider;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class BootstrapProvidersTest extends TestCase
{
    public function test_list_state_has_no_global_binding_or_alias_while_decorator_remains_available(): void
    {
        $this->assertFalse(app()->bound('AdminList'));
        $this->assertArrayNotHasKey('AdminList', config('app.aliases'));
        $this->assertInstanceOf(AdminDecorator::class, app('AdminDecorator'));
        $this->assertSame(\App\eraCms\Admin\Facades\AdminDecorator::class, config('app.aliases.AdminDecorator'));
    }

    public function test_eracms_providers_are_loaded(): void
    {
        $expectedProviders = [
            EraCmsServiceProvider::class,
            SystemServiceProvider::class,
            StoreServiceProvider::class,
            AdminListServiceProvider::class,
        ];

        $loadedProviders = array_keys(app()->getLoadedProviders());

        foreach ($expectedProviders as $provider) {
            $this->assertContains($provider, $loadedProviders, "Provider {$provider} is not loaded");
        }
    }

    public function test_flash_state_has_no_global_binding_alias_or_view_namespace_while_the_shared_view_remains_available(): void
    {
        $this->assertFalse(app()->bound('flash'));
        $this->assertArrayNotHasKey('Flash', config('app.aliases'));
        $this->assertFalse(View::exists('flash::notification'));
        $this->assertTrue(View::exists('shared.notification'));
    }
}
