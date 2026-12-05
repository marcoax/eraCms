<?php

use App\eraCms\Domain\Store\Controllers\Payment\PayPalWebhookController;
use App\eraCms\Domain\Website\Capability;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API ROUTES
|--------------------------------------------------------------------------
|
| Each API is switched on and off per installation: the User API by the
| user-api Capability, the Admin API in config/eraCms/api/routes.php. A
| switched-off API registers none of its routes: one catch-all answers 404
| as JSON:API for every method on its prefix. Route::fallback() alone would
| answer writes 405, as it is GET-only.
|
*/
if (Capability::UserApi->enabled()) {
    Route::prefix('v1')
        ->middleware('localone')
        ->name('developer.')
        ->group(base_path('routes/api/user.php'));
} else {
    Route::any('v1/{path?}', fn () => abort(404))->where('path', '.*');
}

if (config('eraCms.api.routes.admin.enabled')) {
    Route::prefix('admin/v1')
        ->withoutMiddleware('throttle:api')
        ->middleware(['localone', 'admin-api', 'throttle:admin-api'])
        ->name('admin-api.')
        ->group(base_path('routes/api/admin.php'));
} else {
    Route::any('admin/v1/{path?}', fn () => abort(404))->where('path', '.*');
}

Route::post('paypal/webhook', PayPalWebhookController::class)->name('paypal.webhook');

/*
 * Unknown API URLs must fail as API, not fall through to the website's
 * Route::fallback(), which redirects to the localised homepage.
 */
Route::fallback(fn () => abort(404));
