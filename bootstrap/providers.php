<?php

use App\eraCms\Admin\Providers\AdminListServiceProvider;
use App\eraCms\Admin\Providers\AdminViewServiceProvider;
use App\eraCms\Domain\SocialAccount\SocialAuthServiceProvider;
use App\eraCms\Domain\Store\StoreServiceProvider;
use App\eraCms\Domain\User\UserServiceProvider;
use App\eraCms\Providers\EraCmsServiceProvider;
use App\eraCms\Providers\SystemServiceProvider;
use App\eraCms\Website\Providers\HtmlMenuServiceProvider;
use App\eraCms\Website\Providers\WebsiteServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\DemoServiceProvider;
use App\Providers\RouteServiceProvider;
use Artesaos\SEOTools\Providers\SEOToolsServiceProvider;
use Cocur\Slugify\Bridge\Laravel\SlugifyServiceProvider;
use Jenssegers\Agent\AgentServiceProvider;
use Laravel\Socialite\SocialiteServiceProvider;
use Srmklive\PayPal\Providers\PayPalServiceProvider;

return [

    /*
     * Application Service Providers...
     */
    DemoServiceProvider::class,
    AppServiceProvider::class,
    RouteServiceProvider::class,

    /*
     * Vendor Service Providers...
     */
    SEOToolsServiceProvider::class,
    SlugifyServiceProvider::class,
    PayPalServiceProvider::class,
    AgentServiceProvider::class,
    SocialiteServiceProvider::class,

    /*
     * eraCms Service Providers...
     */
    EraCmsServiceProvider::class,
    SystemServiceProvider::class,
    StoreServiceProvider::class,
    AdminListServiceProvider::class,
    AdminViewServiceProvider::class,
    HtmlMenuServiceProvider::class,
    WebsiteServiceProvider::class,
    UserServiceProvider::class,
    SocialAuthServiceProvider::class,

];
