<?php

use App\eraCms\Website\Controllers\APIController;
use App\eraCms\Website\Controllers\Auth\ForgotPasswordController;
use App\eraCms\Website\Controllers\Auth\LoginController;
use App\eraCms\Website\Controllers\Auth\RegisterController;
use App\eraCms\Website\Controllers\Auth\ResetPasswordController;
use App\eraCms\Website\Controllers\ContactController;
use App\eraCms\Website\Controllers\CoursesController;
use App\eraCms\Website\Controllers\FaqController;
use App\eraCms\Website\Controllers\NewsController;
use App\eraCms\Website\Controllers\PagesController;
use App\eraCms\Website\Controllers\ProductController;
use App\eraCms\Website\Controllers\ProjectController;
use App\eraCms\Website\Controllers\SearchController;
use App\eraCms\Website\Controllers\WebsiteFormController;

/*
|--------------------------------------------------------------------------
| FRONT END
|--------------------------------------------------------------------------
*/
Route::group(['middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'usercart']], function () {
    // Api
    Route::post('/api/newsletter', [APIController::class, 'subscribeNewsletter'])->middleware('capability:newsletter');

    // Logout stays reachable with the reserved area off, so a session opened before still ends.
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('capability:reserved-area')->group(function () {
        // Authentication routes...
        Route::get('users/login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('users/login', [LoginController::class, 'login']);

        // Reserved area user routes
        Route::group(['middleware' => ['auth']], function () {
            Route::prefix('users')->group(base_path('routes/frontend/reserved_area.php'));
        });

        // Registration routes...
        Route::get('/register', [RegisterController::class, 'showRegistrationForm']);
        Route::post('/register', [RegisterController::class, 'register']);

        // Password Reset Routes...
        Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm']);
        Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail']);
        Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm']);
        Route::post('password/reset', [ResetPasswordController::class, 'reset']);
    });

    // Pages routes...
    Route::get('/', [PagesController::class, 'home']);
    /*
    |--------------------------------------------------------------------------
    | SEARCH
    |--------------------------------------------------------------------------
    */
    Route::prefix('search')->group(function () {
        Route::get('', [SearchController::class, 'index']);

    });

    /*
    |--------------------------------------------------------------------------
    | Courses
    |--------------------------------------------------------------------------
    */

    Route::get(LaravelLocalization::transRoute('routes.courses'), CoursesController::class)->name('courses');

    /*
    |--------------------------------------------------------------------------
    | NEWS
    |--------------------------------------------------------------------------
    */
    Route::prefix(LaravelLocalization::transRoute('routes.news'))->group(function () {
        Route::get('', [NewsController::class, 'news']);
        Route::get('/tags/{tags}', [NewsController::class, 'newsByTags']);
        Route::get('/{slug}', [NewsController::class, 'news']);
    });

    /*
    |--------------------------------------------------------------------------
    | FAQS
    |--------------------------------------------------------------------------
    */
    Route::prefix('faq')->group(function () {
        Route::get('/', [FaqController::class, 'index']);
        Route::get('/{slug}', fn () => abort(404));
    });

    /*
    |--------------------------------------------------------------------------
    | PROJECTS/PORTFOLIO
    |--------------------------------------------------------------------------
    */

    Route::get(LaravelLocalization::transRoute('routes.projects_index'), [ProjectController::class, 'index']);
    Route::get(LaravelLocalization::transRoute('routes.projects'), [ProjectController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | PRODUCTS
    |--------------------------------------------------------------------------
    */
    Route::get(LaravelLocalization::transRoute('routes.category'), [ProductController::class, 'category'])->name('shop.index');
    Route::get(LaravelLocalization::transRoute('routes.products'), [ProductController::class, 'products']);

    Route::get(LaravelLocalization::transRoute('routes.contacts'), ContactController::class);
    Route::post('/contacts/', [WebsiteFormController::class, 'getContactUsForm'])->middleware('capability:contact-form');

    // store page
    Route::group(['as' => 'store.'], base_path('routes/frontend/store.php'));

    Route::group(['as' => 'social_auth.', 'middleware' => ['capability:reserved-area', 'setting:enable_social_auth']], base_path('routes/frontend/social_auth.php'));

    Route::get('/{parent}/{child}', [PagesController::class, 'pages']);
    Route::get('/{parent?}/', [PagesController::class, 'pages']);

});
