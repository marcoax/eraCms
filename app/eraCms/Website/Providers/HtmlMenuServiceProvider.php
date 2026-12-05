<?php

namespace App\eraCms\Website\Providers;

use App;
use App\eraCms\Domain\Website\Decorator\HtmlMenu;
use App\eraCms\Domain\Website\Decorator\NavigationMenu;
use Illuminate\Support\ServiceProvider;

class HtmlMenuServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function boot() {}

    /**
     * @return void
     */
    public function register()
    {

        App::bind('HtmlMenu', function () {
            return new HtmlMenu;
        });
        App::bind('NavigationMenu', function () {
            return new NavigationMenu;
        });
    }
}
