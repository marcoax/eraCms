<?php

use App\eraCms\Admin\Facades\AdminDecorator;
use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\Domain\User\Facades\UserFeatures;
use App\eraCms\Tools\SettingHelper;
use App\eraCms\Website\Facades\EraFeatures;
use App\eraCms\Website\Facades\HtmlMenu;
use App\eraCms\Website\Facades\NavigationMenu;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Support\Facades\Facade;
use Jenssegers\Agent\Facades\Agent;
use Laravel\Socialite\Facades\Socialite;

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'eraCms'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Editor
    |--------------------------------------------------------------------------
    |
    | The editor opened by the file links on Laravel's error page and in dump
    | output, such as "phpstorm" or "vscode". Empty disables the links.
    |
    */

    'editor' => env('APP_EDITOR') ?: null,

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. eraCms sets it
    | to "Europe/Rome".
    |
    */

    'timezone' => 'Europe/Rome',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    | With ERACMS_LANG_ENABLED on, the locale must also be enabled in
    | supportedLocales of config/laravellocalization.php, or the boot fails
    | with UnsupportedLocaleException.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'locales' => ['en' => 'English', 'it' => 'Italiano'],

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    |
    | This array of class aliases will be registered when this application
    | is started. However, feel free to register as many as you wish as
    | the aliases are "lazy" loaded so they don't hinder performance.
    |
    */

    'aliases' => Facade::defaultAliases()->merge([
        /*
        |--------------------------------------------------------------------------
        | EraCms-Custom add-onVendor Class Aliases
        |--------------------------------------------------------------------------
        */

        'Carbon' => 'Carbon\Carbon',
        'Slugify' => 'Cocur\Slugify\Bridge\Laravel\SlugifyFacade',
        'Agent' => Agent::class,

        'Socialite' => Socialite::class,

        /*
         |--------------------------------------------------------------------------
         | EraCms-Custom add-onClass Aliases
         |--------------------------------------------------------------------------
        */

        'AdminDecorator' => AdminDecorator::class,

        'SEO' => SEOTools::class,
        'SEOMeta' => SEOMeta::class,
        'Setting' => SettingHelper::class,
        'HtmlMenu' => HtmlMenu::class,
        'NavigationMenu' => NavigationMenu::class,
        'UserFeatures' => UserFeatures::class,
        'EraFeatures' => EraFeatures::class,

        /*
         |--------------------------------------------------------------------------
         | EraCms-Custom add-onStore Class Aliases
         |--------------------------------------------------------------------------
        */
        'StoreHelper' => StoreHelper::class,
        'StoreFeatures' => StoreFeatures::class,

    ])->toArray(),

];
