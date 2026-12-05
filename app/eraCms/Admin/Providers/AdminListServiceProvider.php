<?php

namespace App\eraCms\Admin\Providers;

use App;
use App\eraCms\Admin\Decorators\AdminDecorator;
use Illuminate\Support\ServiceProvider;

class AdminListServiceProvider extends ServiceProvider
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
        App::bind('AdminDecorator', function () {
            return new AdminDecorator;
        });
    }
}
