<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', [Admin\LoginController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [Admin\LoginController::class, 'store'])->middleware('guest')->name('admin.login.store');

Route::middleware(['auth', 'role:admin', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/active', [Admin\UserController::class, 'toggle'])->name('users.toggle');

    Route::get('/stores', [Admin\StoreController::class, 'index'])->name('stores.index');
    Route::get('/stores/{store}', [Admin\StoreController::class, 'show'])->name('stores.show');
    Route::get('/stores/{store}/document', [Admin\StoreController::class, 'document'])->name('stores.document');
    Route::patch('/stores/{store}/approve', [Admin\StoreController::class, 'approve'])->name('stores.approve');
    Route::patch('/stores/{store}/reject', [Admin\StoreController::class, 'reject'])->name('stores.reject');
    Route::patch('/stores/{store}/suspend', [Admin\StoreController::class, 'suspend'])->name('stores.suspend');
    Route::patch('/stores/{store}/sustainability/{claim}', [Admin\SustainabilityController::class, 'update'])->name('stores.sustainability.update');

    Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}', [Admin\ProductController::class, 'show'])->name('products.show');
    Route::patch('/products/{product}/block', [Admin\ProductController::class, 'block'])->name('products.block');

    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'destroy']);
    Route::patch('occasions/{occasion}/visibility', [Admin\OccasionController::class, 'visibility'])->name('occasions.visibility');
    Route::resource('occasions', Admin\OccasionController::class)->except(['show', 'destroy']);

    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'status'])->name('orders.status');
    Route::patch('/orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/group-gifts', [Admin\GroupGiftController::class, 'index'])->name('group-gifts.index');
    Route::get('/group-gifts/{groupGift}', [Admin\GroupGiftController::class, 'show'])->name('group-gifts.show');
    Route::patch('/group-gifts/{groupGift}/cancel', [Admin\GroupGiftController::class, 'cancel'])->name('group-gifts.cancel');

    Route::get('/reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/approve', [Admin\ReviewController::class, 'approve'])->name('reviews.approve');
    Route::patch('/reviews/{review}/reject', [Admin\ReviewController::class, 'reject'])->name('reviews.reject');
});
