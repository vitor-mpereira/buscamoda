<?php

use App\Modules\Catalog\Http\OfferController;
use App\Modules\Catalog\Http\OfferImageController;
use App\Modules\Identity\Http\AdminSessionController;
use App\Modules\Supplier\Http\SupplierController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Foundation', ['appName' => config('app.name')]);

$offerRoutes = static function (bool $api): void {
    Route::resource('offers', OfferController::class)->except($api ? ['create', 'edit'] : 'edit');
    Route::post('offers/{offer}/publish', [OfferController::class, 'publish'])->name('offers.publish');
    Route::post('offers/{offer}/pause', [OfferController::class, 'pause'])->name('offers.pause');
    Route::scopeBindings()->prefix('offers/{offer}/images')->name('offers.images.')->group(function (): void {
        Route::post('/', [OfferImageController::class, 'store'])->name('store');
        Route::get('{image}', [OfferImageController::class, 'show'])->name('show');
        Route::post('{image}', [OfferImageController::class, 'replace'])->name('replace');
        Route::delete('{image}', [OfferImageController::class, 'destroy'])->name('destroy');
    });
};

Route::prefix('admin')->name('admin.')->middleware('cache.headers:private;no_store')->group(function () use ($offerRoutes): void {
    Route::get('login', [AdminSessionController::class, 'create'])->middleware('guest')->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware(['guest', 'throttle:admin-login'])->name('login.store');
    Route::post('logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'can:access-admin'])->group(function () use ($offerRoutes): void {
        Route::redirect('/', '/admin/suppliers');
        Route::resource('suppliers', SupplierController::class)->except('edit');
        Route::patch('suppliers/{supplier}/authorization', [SupplierController::class, 'authorization'])->name('suppliers.authorization');
        $offerRoutes(false);
    });
});

Route::prefix('api/v1/admin')->name('api.admin.')->middleware(['auth', 'can:access-admin', 'cache.headers:private;no_store'])->group(function () use ($offerRoutes): void {
    Route::apiResource('suppliers', SupplierController::class);
    Route::patch('suppliers/{supplier}/authorization', [SupplierController::class, 'authorization'])->name('suppliers.authorization');
    $offerRoutes(true);
});
