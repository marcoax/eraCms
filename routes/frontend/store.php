<?php

use App\eraCms\Api\User\V1\CatalogueApiController;
use App\eraCms\Domain\Store\Api\CouponDeleteController;
use App\eraCms\Domain\Store\Api\CouponValidateController;
use App\eraCms\Domain\Store\Api\DuplicateOrderController;
use App\eraCms\Domain\Store\Api\OrdersApiController;
use App\eraCms\Domain\Store\Api\ResendOrderNotification;
use App\eraCms\Domain\Store\Api\ResetCartController;
use App\eraCms\Domain\Store\Api\StoreAPIController;
use App\eraCms\Domain\Store\Api\UpdateCartQuantityController;
use App\eraCms\Domain\Store\Api\UpdateCartQuantityFromStepperController;
use App\eraCms\Domain\Store\Api\WishlistController;
use App\eraCms\Domain\Store\Controllers\AddressStepController;
use App\eraCms\Domain\Store\Controllers\CartController;
use App\eraCms\Domain\Store\Controllers\ConfirmStepController;
use App\eraCms\Domain\Store\Controllers\MainStoreController;
use App\eraCms\Domain\Store\Controllers\Order\OrderPaymentController;
use App\eraCms\Domain\Store\Controllers\Order\OrderResultController;
use App\eraCms\Domain\Store\Controllers\Payment\StorePaymentManagerController;
use App\eraCms\Domain\Store\Controllers\PaymentMethodStepController;

Route::get('/cart/', CartController::class)->name('cart')->middleware('capability:store');

Route::controller(MainStoreController::class)
    ->middleware(['capability:store'])
    ->as('cart.')
    ->group(function () {
        Route::get('/order-login/', 'orderLogin')->name('login');
        Route::get('/order-submit/', 'orderSubmit')->name('detail');
    });

Route::group(['middleware' => ['capability:store', 'auth']], function () {

    // CART STEP ROUTES
    Route::prefix('/cart')->group(function () {
        Route::get('/address', [AddressStepController::class, 'view'])->name('cart.step_1');
        Route::post('/address', [AddressStepController::class, 'store']);
        Route::get('/payment', [PaymentMethodStepController::class, 'view'])->name('cart.payment');
        Route::post('/payment', [PaymentMethodStepController::class, 'store']);
        Route::get('/resume', [ConfirmStepController::class, 'view'])->name('cart.resume');
        Route::post('/resume', [ConfirmStepController::class, 'view']);
    });

    // ORDER ROUTES
    Route::post('/order-send/', [StorePaymentManagerController::class, 'handle'])->name('order.send');
    // GENERIC ORDER CONFIRMATION
    Route::get('/order-confirm/{token}', [OrderResultController::class, 'view'])->name('order.confirm.success');
    // PAYPAL PAYEMENT
    Route::get('/order-payment-confirm/{token?}', [OrderPaymentController::class, 'orderPaymentConfirm'])->name('order.payment.confirm');
    Route::get('/order-payment-cancel/{cart:token}', [OrderPaymentController::class, 'cancel'])->name('order.payment.cancel');
});

/*
|--------------------------------------------------------------------------
| STORE API
|--------------------------------------------------------------------------
*/

Route::group([], function () {
    // store cart section
    Route::controller(StoreAPIController::class)
        ->prefix('api/store/')
        ->as('api.store.')
        ->group(function () {
            Route::post('cart-item-add', 'storeCartItemAdd')->name('cart-item-add');
            Route::post('cart-item-remove', 'storeCartItemRemove')->name('cart-item-remove');
        });

    Route::post('api/store/cart-item-update', UpdateCartQuantityController::class)->name('api.store.cart-item-update');
    Route::post('api/store/cart-item-update-stepper', UpdateCartQuantityFromStepperController::class)->name('api.store.cart-item-update-stepper');
    Route::post('api/store/cart-reset', ResetCartController::class)->name('api.store.cart-reset');
    // store coupon section
    Route::get('api/store/validate-coupon', CouponValidateController::class)->name('coupon.validate');
    Route::delete('api/store/coupon-remove', CouponDeleteController::class)->name('coupon.remove');

    Route::get('api/catalogue', [CatalogueApiController::class, 'index'])->name('catalogue.index');

});

Route::group(['middleware' => ['auth']], function () {

    // store wishlist section
    Route::controller(WishlistController::class)
        ->prefix('api/wishlist')
        ->as('wishlist')
        ->group(function () {
            Route::post('add_item', 'addItem')->name('add_item');
            Route::post('delete_item', 'deleteItem')->name('deleteItem');
        });

    Route::controller(OrdersApiController::class)
        ->prefix('api/store/orders')
        ->as('api.store.')
        ->group(function () {
            Route::get('', 'index')->name('orders');
        });
    // store order action section
    Route::prefix('api/store/order/')->group(function () {
        Route::get('resend-notification/{order:token}', ResendOrderNotification::class)->name('order.resend-notification');
        Route::get('duplicate/{order:token}', DuplicateOrderController::class)->name('order.duplicate');
    });
});
