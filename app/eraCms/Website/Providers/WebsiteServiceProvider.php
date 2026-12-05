<?php

namespace App\eraCms\Website\Providers;

use App;
use App\eraCms\Domain\Store\StoreHelper;
use App\eraCms\Tools\Features;
use App\eraCms\Tools\Media\ImageGenerator;
use App\eraCms\Tools\Media\ImageStorage;
use App\eraCms\Tools\Media\ImageTransformer;
use App\eraCms\Tools\Media\InterventionImageTransformer;
use App\View\Components\Website\Media\MediaCarousel;
use App\View\Composers\ComingSoonComposer;
use App\View\Composers\ReservedAreaComposer;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class WebsiteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('website.coming_soon', ComingSoonComposer::class);
        View::composer('components.website.users.reserved-area', ReservedAreaComposer::class);
        Blade::component('website.media.carousel', MediaCarousel::class);
    }

    /**
     * @return void
     */
    public function register()
    {
        App::bind('StoreHelper', function () {
            return new StoreHelper;
        });
        App::bind('EraFeatures', function () {
            return new Features;
        });
        $this->app->singleton(ImageTransformer::class, InterventionImageTransformer::class);
        $this->app->singleton(ImageGenerator::class, function (Application $app): ImageGenerator {
            return new ImageGenerator(
                ImageStorage::fromConfig(),
                $app->make(ImageTransformer::class),
                (int) config('eraCms.media.image.max_dimension'),
            );
        });
    }
}
