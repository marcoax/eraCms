<?php

use App\eraCms\Domain\Store\Controllers\OrderControllers;
use App\eraCms\Domain\Store\Controllers\WishlistController;
use App\eraCms\Website\Controllers\UpdatePasswordController;
use App\eraCms\Website\Controllers\UserAvatarApiController;
use App\eraCms\Website\Controllers\UserDashboardController;
use App\eraCms\Website\Controllers\UserProfileController;
use App\eraCms\Website\Controllers\UserProfileUpdateController;

Route::get('/dashboard', UserDashboardController::class)->name('user.dashboard');
Route::get('/profile', UserProfileController::class)->name('user.profile');
Route::post('/profile', UserProfileUpdateController::class);

Route::post('/change-password', [UpdatePasswordController::class, 'update_password'])->name('user.change-password');
Route::get('/order-detail/{order}', [OrderControllers::class, 'show'])->name('order.detail');

Route::post('/avatar', [UserAvatarApiController::class, 'create'])->name('user.avatar-upload');
Route::delete('/avatar', [UserAvatarApiController::class, 'delete'])->name('user.avatar-delete');

Route::get('/wishlist', [WishlistController::class, 'index'])->name('user.wishlist');
