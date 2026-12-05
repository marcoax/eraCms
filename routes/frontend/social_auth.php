<?php

use App\eraCms\Domain\SocialAccount\Controllers\RedirectToProviderController;
use App\eraCms\Domain\SocialAccount\Controllers\SocialAuthController;

Route::group([], function () {
    Route::get('social_auth/{provider}', RedirectToProviderController::class);
    Route::get('social_auth/{provider}/callback', [SocialAuthController::class, 'handleProviderCallback']);
    Route::get('social_auth/{provider}/reset', [SocialAuthController::class, 'reset']);
});
