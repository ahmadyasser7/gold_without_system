<?php

use App\Http\Controllers\Api\StoreCatalogController;
use App\Http\Controllers\Api\StoreCustomerController;
use App\Http\Controllers\Api\StoreReservationController;
use Illuminate\Support\Facades\Route;

// كل هذي المسارات مخصّصة لاتصال سيرفر-لسيرفر من باكيند المتجر الإلكتروني المنفصل (Sanctum token)
Route::middleware(['auth:sanctum', 'api-workspace'])->prefix('store')->group(function () {
    Route::get('/catalog', [StoreCatalogController::class, 'index'])->name('api.store.catalog');
    Route::get('/items/search', [StoreCatalogController::class, 'search'])->middleware('throttle:60,1')->name('api.store.items.search');
    Route::get('/items/browse', [StoreCatalogController::class, 'browse'])->middleware('throttle:60,1')->name('api.store.items.browse');
    Route::get('/items/state', [StoreCatalogController::class, 'state'])->middleware('throttle:60,1')->name('api.store.items.state');

    Route::post('/reservations', [StoreReservationController::class, 'store'])->name('api.store.reservations.store');
    Route::get('/reservations/{reservation}', [StoreReservationController::class, 'show'])->name('api.store.reservations.show');
    Route::post('/reservations/{reservation}/confirm', [StoreReservationController::class, 'confirm'])->name('api.store.reservations.confirm');
    Route::post('/reservations/{reservation}/cancel', [StoreReservationController::class, 'cancel'])->name('api.store.reservations.cancel');

    Route::post('/customers/sync', [StoreCustomerController::class, 'sync'])->name('api.store.customers.sync');
});
