<?php

use App\Http\Controllers\Vendor;
use Illuminate\Support\Facades\Route;

Route::get('/vendor/login', [Vendor\LoginController::class, 'create'])->name('vendor.login');
Route::post('/vendor/login', [Vendor\LoginController::class, 'store'])->middleware('guest')->name('vendor.login.store');

Route::get('/sell', [Vendor\ApplicationController::class, 'landing'])->name('vendor.apply');

Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/sell/apply', [Vendor\ApplicationController::class, 'create'])->name('vendor.application');
    Route::post('/sell/apply', [Vendor\ApplicationController::class, 'store'])->name('vendor.apply.store');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureStoreOwner::class, 'verified'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/', [Vendor\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/settings', [\App\Http\Controllers\ProfileController::class, 'editVendor'])->name('settings.edit');
    Route::patch('/settings', [\App\Http\Controllers\ProfileController::class, 'update'])->name('settings.update');

    Route::get('/notifications', [Vendor\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [Vendor\NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{id}', [Vendor\NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/store', [Vendor\StoreController::class, 'edit'])->name('store.edit');
    Route::put('/store', [Vendor\StoreController::class, 'update'])->name('store.update');
    Route::post('/store/sustainability', [Vendor\SustainabilityController::class, 'store'])->middleware('throttle:15,1')->name('store.sustainability.store');
    Route::delete('/store/sustainability/{claim}', [Vendor\SustainabilityController::class, 'destroy'])->name('store.sustainability.destroy');

    Route::get('/subscription', [Vendor\SubscriptionController::class, 'show'])->name('subscription');
    Route::post('/subscription/renew', [Vendor\SubscriptionController::class, 'renew'])->name('subscription.renew');
    Route::get('/subscription/{payment}/success', [Vendor\SubscriptionController::class, 'success'])->name('subscription.success');

    Route::middleware('store.approved')->group(function () {
        Route::get('/products', [Vendor\ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [Vendor\ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [Vendor\ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [Vendor\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [Vendor\ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/status', [Vendor\ProductController::class, 'toggle'])->name('products.toggle');

        Route::get('/inbox/{customer?}', [Vendor\InboxController::class, 'index'])->name('inbox');
        Route::post('/inbox/{customer}', [Vendor\InboxController::class, 'send'])->middleware('throttle:20,1')->name('inbox.send');

        Route::get('/orders', [Vendor\OrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}', [Vendor\OrderController::class, 'update'])->name('orders.update');
    });
});
