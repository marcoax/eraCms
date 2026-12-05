<?php

namespace App\eraCms\Domain\SocialAccount;

use App\eraCms\Domain\SocialAccount\View\Components\ButtonComponent;
use App\eraCms\Domain\SocialAccount\View\Components\HeaderComponent;
use App\eraCms\Domain\SocialAccount\View\Components\ItemsComponent;
use App\eraCms\Domain\SocialAccount\View\Components\LoginComponent;
use Illuminate\Support\ServiceProvider;

class SocialAuthServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->registerBladeClasses()->registerPublishables();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'eracms_social');

        $this->loadViewComponentsAs('eracms_social', [
            ItemsComponent::class,
            LoginComponent::class,
            HeaderComponent::class,
            ButtonComponent::class,
        ]);

        $this->publishes([
            __DIR__.'resources/views' => resource_path('views/vendor/eracms_social'),
        ]);
    }

    protected function registerPublishables(): self
    {
        return $this;
    }

    protected function registerBladeClasses(): self
    {
        return $this;
    }
}
