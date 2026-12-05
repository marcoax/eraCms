<?php

use App\eraCms\Api\User\V1\ArticlesController;
use App\eraCms\Api\User\V1\Auth\AuthUserController;
use App\eraCms\Api\User\V1\CategoryController;
use App\eraCms\Api\User\V1\CourseController;
use App\eraCms\Api\User\V1\FaqController;
use App\eraCms\Api\User\V1\ForgotPasswordController;
use App\eraCms\Api\User\V1\LinksController;
use App\eraCms\Api\User\V1\LocationController;
use App\eraCms\Api\User\V1\MetricController;
use App\eraCms\Api\User\V1\NewsController;
use App\eraCms\Api\User\V1\ProductController;
use App\eraCms\Api\User\V1\ProjectController;
use App\eraCms\Api\User\V1\TagsController;
use App\eraCms\Api\User\V1\UserController;
use App\Models\Tag;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| USER API
|--------------------------------------------------------------------------
|
| Website users and their apps, under /api/v1. Mounted by routes/api.php
| when the user-api Capability is on.
|
*/

Route::prefix('auth')->group(function () {
    Route::middleware(['capability:reserved-area', 'throttle:api-auth'])->group(function () {
        Route::post('/register', [AuthUserController::class, 'create'])->name('auth.register');
        Route::post('/login', [AuthUserController::class, 'login'])->name('auth.login');
        Route::post('/forgot', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('auth.forgot');
    });
    // Logout stays reachable with the reserved area off, as on the website.
    Route::get('/logout', [AuthUserController::class, 'logout'])->name('auth.logout')->middleware('user-api-auth');
});

/*
 * Protected Route Routes
 */
Route::group(['middleware' => 'user-api-auth'], function () {

    Route::prefix('user')->middleware('capability:reserved-area')->group(function () {
        Route::get('', [UserController::class, 'show'])->name('user.show');
        Route::post('/update-password', [UserController::class, 'update_password'])->name('user.update_password');
        Route::post('/update', [UserController::class, 'update'])->name('user.update');
    });

    Route::prefix('product')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('product.index');
        Route::get('/{id}', [ProductController::class, 'show'])->whereNumber('id')->name('product.show');
    });

    // The parameter is named `id` and constrained to digits on purpose: the
    // controllers type-hint `int $id` (R03), and without the constraint a
    // non-numeric segment reaches PHP as a TypeError — a 500 where the
    // contract promises a 404.
    foreach ([
        'articles' => ArticlesController::class,
        'news' => NewsController::class,
        'faqs' => FaqController::class,
        'projects' => ProjectController::class,
        'courses' => CourseController::class,
        'links' => LinksController::class,
        'metrics' => MetricController::class,
        'locations' => LocationController::class,

    ] as $resource => $controller) {
        Route::apiResource($resource, $controller)
            ->only(['index', 'show'])
            ->parameters([$resource => 'id'])
            ->whereNumber('id');
    }

    // Categories resolve by slug, the lookup exception R03 allows, so they
    // stay out of the loop above — but keep its shape and its naming.
    Route::apiResource('categories', CategoryController::class)
        ->only(['index', 'show'])
        ->parameters(['categories' => 'slug']);

    Route::get('tags/{relation?}', [TagsController::class, 'index'])->name('tags.relation')->whereIn('relation', Tag::TAGGABLE_RELATIONS);

});
