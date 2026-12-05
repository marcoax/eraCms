<?php

/*
|--------------------------------------------------------------------------
| ADMIN ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix(admin_resolve_path())
    ->middleware('adminiconset')
    ->group(base_path('routes/admin/index.php'));

/*
|--------------------------------------------------------------------------
| FRONT END ROUTES
|--------------------------------------------------------------------------
*/
Route::prefix(LaravelLocalization::setLocale())->group(base_path('routes/frontend/index.php'));

/*
|--------------------------------------------------------------------------
| FALLBACK ROUTES
|--------------------------------------------------------------------------
*/

Route::fallback(function () {
    return redirect(url_locale('/'));
});
