<?php

/*
|--------------------------------------------------------------------------
| ADMIN Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of the routes that are handled
| by your application. Just tell Laravel the URIs it should respond
| to using a Closure or controller method. Build something great!
|
*/

use App\eraCms\Admin\Controllers\AdminApiDocsController;
use App\eraCms\Admin\Controllers\AdminApiDocsOpenApiController;
use App\eraCms\Admin\Controllers\AdminApiDocsPostmanController;
use App\eraCms\Admin\Controllers\AdminImpersonateController;
use App\eraCms\Admin\Controllers\AdminListExportController;
use App\eraCms\Admin\Controllers\AdminOrderResendNotificationController;
use App\eraCms\Admin\Controllers\AdminPagesController;
use App\eraCms\Admin\Controllers\Auth\ForgotPasswordController;
use App\eraCms\Admin\Controllers\Auth\LoginController;
use App\eraCms\Admin\Controllers\Auth\ResetPasswordController;
use App\eraCms\Admin\Dictionary\ExportFormatType;
use App\eraCms\Admin\Middleware\AdminCreateRole;
use App\eraCms\Admin\Middleware\AdminEditRole;
use App\eraCms\Admin\Middleware\AdminExportRole;
use App\eraCms\Admin\Middleware\AdminResendNotificationRole;
use App\eraCms\Admin\Middleware\AdminRole;
use App\eraCms\Admin\Middleware\AdminStoreRole;
use App\eraCms\Api\Admin\Middleware\AdminApiDocsAccess;

Route::group(['namespace' => 'Admin', 'middleware' => ['adminauth', 'setlocaleadmin']], function () {
    Route::get('/', [AdminPagesController::class, 'home'])->name('admin_dashboard');

    Route::get('/list/{section?}/{sub?}', [AdminPagesController::class, 'lista'])->middleware(AdminRole::class)->name('admin_list');
    Route::get('/api/list/{section}', [AdminPagesController::class, 'listData'])->middleware(AdminRole::class)->name('admin_list_data');
    Route::get('/view/{section}/{id?}/{type?}', [AdminPagesController::class, 'view'])->middleware(AdminRole::class)->name('admin_view');

    Route::get('/create/{section}', [AdminPagesController::class, 'create'])->middleware(AdminCreateRole::class)->name('admin_create');
    Route::post('/create/{section}', [AdminPagesController::class, 'store'])->middleware(AdminStoreRole::class)->name('admin_store');

    Route::get('/edit/{section}/{id?}/{type?}', [AdminPagesController::class, 'edit'])->middleware(AdminEditRole::class)->name('admin_edit');
    Route::post('/edit/{section}/{id?}', [AdminPagesController::class, 'update'])->middleware(AdminStoreRole::class)->name('admin_update');

    Route::get('/delete/{section}/{id?}', fn (): never => abort(405, '', ['Allow' => '']))->name('admin_destroy');
    Route::get('/duplicate/{section}/{id?}/{type?}', fn (): never => abort(405, '', ['Allow' => 'POST']));
    Route::post('/duplicate/{section}/{id?}/{type?}', [AdminPagesController::class, 'duplicate'])->middleware(AdminCreateRole::class)->name('admin_duplicate');

    Route::get('/file_view/{section}/{id}/{key}', [AdminPagesController::class, 'file_view'])->middleware(AdminRole::class)->name('file_view');

    Route::post('/resend-notification/{section}/{id}', '\\'.AdminOrderResendNotificationController::class)
        ->whereIn('section', ['orders'])
        ->whereUuid('id')
        ->middleware(AdminResendNotificationRole::class)
        ->name('admin_order_resend_notification');

    Route::group(['prefix' => 'impersonate', 'middleware' => ['adminimpersonate']], function () {
        Route::post('/adminusers/{id}', [AdminImpersonateController::class, 'impersonateAdmin'])->whereNumber('id')->name('impersonate_admin');
        Route::post('/users/{id}', [AdminImpersonateController::class, 'impersonateUser'])->whereNumber('id')->name('impersonate_user');
    });

    /*
     * Deliberately outside the `adminimpersonate` group: that middleware asks
     * the current — borrowed — identity for the `su` role and would lock the
     * operator out of their own exit. POST for the same reason logout is.
     */
    Route::post('/impersonate/stop', [AdminImpersonateController::class, 'stop'])->name('impersonate_stop');

    /*
    |--------------------------------------------------------------------------
    | API
    |--------------------------------------------------------------------------
    */
    Route::prefix('api')->group(base_path('routes/admin/api.php'));

    /*
     * The Admin API documentation on the admin session: what the signed-in operator's tokens get.
     */
    Route::prefix('api-docs')->middleware(AdminApiDocsAccess::class)->group(function () {
        Route::get('/', '\\'.AdminApiDocsController::class)->name('admin_api_docs');
        Route::get('/openapi.json', '\\'.AdminApiDocsOpenApiController::class)->name('admin_api_docs_openapi');
        Route::get('/postman.json', '\\'.AdminApiDocsPostmanController::class)->name('admin_api_docs_postman');
    });

    Route::get('/exportlist/{section}/{format}', '\\'.AdminListExportController::class)
        ->whereIn('format', ExportFormatType::values())
        ->middleware(AdminExportRole::class)
        ->name('admin_exportlist');
});
/*
|--------------------------------------------------------------------------
| ADMIN AUTH
|--------------------------------------------------------------------------
*/
Route::group(['middleware' => 'guest:admin'], function () {
    // Admin Auth and Password routes...
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('admin_login');
    Route::post('login', [LoginController::class, 'login']);
    // Password Reset Routes...
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('admin_forgot');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('admin_reset');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('admin_send_reset');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm']);
});

Route::post('logout', [LoginController::class, 'logout'])->name('admin_logout');
