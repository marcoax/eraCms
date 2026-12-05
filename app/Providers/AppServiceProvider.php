<?php

namespace App\Providers;

use App\Doctor\Diagnostics\MediaUploadConfigurationIsValid;
use App\Doctor\Diagnostics\RouteListIsAvailable;
use App\eraCms\Domain\Admin\PlaceholderContent\AiPlaceholderContentProvider;
use App\eraCms\Domain\Admin\PlaceholderContent\Contracts\PlaceholderContentProvider;
use App\eraCms\Domain\Admin\PlaceholderContent\LocalPlaceholderContentProvider;
use App\eraCms\Domain\Admin\SeoSuggestion\AiSeoSuggestionProvider;
use App\eraCms\Domain\Admin\SeoSuggestion\Contracts\SeoSuggestionProvider;
use App\eraCms\Domain\Admin\SeoSuggestion\SimulatedSeoSuggestionProvider;
use App\eraCms\Tools\ActiveAccountUserProvider;
use App\eraCms\Tools\IconSet;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Laravel\Doctor\Facades\Doctor;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(IconSet::class);
        $this->app->bind(SeoSuggestionProvider::class, fn (): SeoSuggestionProvider => $this->app->make(
            in_array(config('eraCms.admin.seo_suggestion.driver'), ['simulated', 'fake'], true) ? SimulatedSeoSuggestionProvider::class : AiSeoSuggestionProvider::class,
        ));
        $this->app->bind(PlaceholderContentProvider::class, fn (): PlaceholderContentProvider => $this->app->make(
            config('eraCms.admin.placeholder_content.driver') === 'ai' ? AiPlaceholderContentProvider::class : LocalPlaceholderContentProvider::class,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::automaticallyEagerLoadRelationships();

        // Declares the implemented spec version on every JSON:API document.
        JsonApiResource::configure(version: '1.1');
        JsonApiResource::maxRelationshipDepth(1);

        Doctor::diagnostic(MediaUploadConfigurationIsValid::class);
        Doctor::diagnostic(RouteListIsAvailable::class);

        Auth::provider('eloquent-active', fn (Application $app, array $config): ActiveAccountUserProvider => new ActiveAccountUserProvider($app['hash'], $config['model']));
    }
}
