<?php

use App\Modules\Identity\Http\AdminSessionController;
use App\Modules\Supplier\Http\SupplierController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Foundation', ['appName' => config('app.name')]);

Route::prefix('admin')->name('admin.')->middleware('cache.headers:private;no_store')->group(function (): void {
    Route::get('login', [AdminSessionController::class, 'create'])->middleware('guest')->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware(['guest', 'throttle:admin-login'])->name('login.store');
    Route::post('logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
        Route::redirect('/', '/admin/suppliers');
        Route::resource('suppliers', SupplierController::class)->except('edit');
        Route::patch('suppliers/{supplier}/authorization', [SupplierController::class, 'authorization'])->name('suppliers.authorization');
    });
});

Route::prefix('api/v1/admin')->name('api.admin.')->middleware(['auth', 'can:access-admin', 'cache.headers:private;no_store'])->group(function (): void {
    Route::apiResource('suppliers', SupplierController::class);
    Route::patch('suppliers/{supplier}/authorization', [SupplierController::class, 'authorization'])->name('suppliers.authorization');
});
