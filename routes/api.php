<?php

use App\Modules\Catalog\Http\PublicOfferImageController;
use App\Modules\Search\Http\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/search', SearchController::class)->middleware(['web', 'throttle:catalog-search'])->name('api.search.text');
Route::get('/catalog/offers/{offer:slug}/images/{image}', PublicOfferImageController::class)
    ->middleware('web')->scopeBindings()->name('api.catalog.offer-image');
