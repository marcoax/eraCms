<?php

namespace App\eraCms\Providers;

use App\eraCms\Domain\Newsletter\Action\SubscribeNewsletterWithCouponAction;
use App\eraCms\Domain\Newsletter\Contract\SubscribesNewsletter;
use App\eraCms\Domain\User\Action\RegisterUser;
use App\eraCms\Domain\User\Contracts\EraCmsRegistersUser;
use App\eraCms\Rules\FieldLocale;
use App\eraCms\Rules\GoogleRecaptcha;
use App\eraCms\Rules\PageLink;
use App\eraCms\SeoTools\ScriptSafeJsonLd;
use App\eraCms\SeoTools\ScriptSafeJsonLdMulti;
use App\eraCms\Translatable\Locales;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class EraCmsServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function boot()
    {

        Paginator::useTailwind();
        view()->composer('*', function ($view) {
            $view_name = str_replace('.', '-', $view->getName());
            view()->share('view_name', $view_name);
        });

        Validator::extendImplicit('recaptcha', function (string $attribute, mixed $value) {
            $passed = true;
            (new GoogleRecaptcha(0.6))->validate($attribute, $value, function () use (&$passed) {
                $passed = false;
            });

            return $passed;
        });

        Validator::extend('field_locale', function (string $attribute, mixed $value) {
            $passed = true;
            (new FieldLocale)->validate($attribute, $value, function () use (&$passed) {
                $passed = false;
            });

            return $passed;
        });

        Validator::extend('page_link', fn (string $attribute, mixed $value): bool => PageLink::accepts($value));
    }

    public function register(): void
    {
        $this->app->singleton(Locales::class);
        $this->app->bind(EraCmsRegistersUser::class, RegisterUser::class);
        $this->app->bind(SubscribesNewsletter::class, SubscribeNewsletterWithCouponAction::class);
        $this->app->extend('seotools.json-ld', fn (): ScriptSafeJsonLd => new ScriptSafeJsonLd(config('seotools.json-ld.defaults', [])));
        $this->app->extend('seotools.json-ld-multi', fn (): ScriptSafeJsonLdMulti => new ScriptSafeJsonLdMulti(config('seotools.json-ld.defaults', [])));
    }
}
