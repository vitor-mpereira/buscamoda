<?php

use App\Modules\Analytics\Http\ContactEventController;
use App\Modules\Analytics\Http\MetricsController;
use App\Modules\Catalog\Http\OfferController;
use App\Modules\Catalog\Http\OfferImageController;
use App\Modules\Catalog\Http\OfferReportController;
use App\Modules\Catalog\Http\PublicCatalogController;
use App\Modules\Catalog\Http\SitemapController;
use App\Modules\Catalog\Import\Http\CatalogImportController;
use App\Modules\Identity\Http\AdminSessionController;
use App\Modules\Search\Http\FeedbackController;
use App\Modules\Search\Http\VisualSearchController;
use App\Modules\Supplier\Http\SupplierController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Foundation', ['appName' => config('app.name')]);
Route::inertia('/uso-e-privacidade', 'UsageGuide')->name('public.usage');
Route::inertia('/busca', 'SearchResults')->name('search.results');
Route::post('/feedback', FeedbackController::class)->middleware('throttle:10,1')->name('feedback.store');
Route::post('/eventos/contato', ContactEventController::class)->middleware('throttle:30,1')->name('events.contact');
Route::get('/ofertas/{slug}', [PublicCatalogController::class, 'offer'])->name('public.offers.show');
Route::get('/fornecedores', [PublicCatalogController::class, 'suppliers'])->name('public.suppliers.index');
Route::get('/fornecedores/{slug}', [PublicCatalogController::class, 'supplier'])->name('public.suppliers.show');
Route::get('/sitemap.xml', SitemapController::class)->name('public.sitemap');
Route::get('/robots.txt', static function () {
    $body = "User-agent: *\nDisallow:\n";
    if (config('app.public_indexing')) {
        $body .= 'Sitemap: '.rtrim(config()->string('app.url'), '/')."/sitemap.xml\n";
    }

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});

Route::post('api/v1/search/image', [VisualSearchController::class, 'store'])
    ->middleware('throttle:visual-search-upload')->block()->name('api.search.visual.store');
Route::get('api/v1/search/{id}', [VisualSearchController::class, 'show'])
    ->whereUuid('id')->middleware('throttle:catalog-search')->name('api.search.visual.show');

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

$importRoutes = static function (): void {
    Route::get('imports', [CatalogImportController::class, 'index'])->name('imports.index');
    Route::post('imports', [CatalogImportController::class, 'store'])->name('imports.store');
    Route::get('imports/{catalogImport}', [CatalogImportController::class, 'show'])->name('imports.show');
    Route::post('imports/{catalogImport}/retry', [CatalogImportController::class, 'retry'])->name('imports.retry');
    Route::get('imports/{catalogImport}/report', [CatalogImportController::class, 'report'])->name('imports.report');
};

Route::prefix('admin')->name('admin.')->middleware('cache.headers:private;no_store')->group(function () use ($offerRoutes, $importRoutes): void {
    Route::get('login', [AdminSessionController::class, 'create'])->middleware('guest')->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware(['guest', 'throttle:admin-login'])->name('login.store');
    Route::post('logout', [AdminSessionController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'can:access-admin'])->group(function () use ($offerRoutes, $importRoutes): void {
        Route::redirect('/', '/admin/suppliers');
        Route::get('metrics', MetricsController::class)->name('metrics.index');
        Route::resource('suppliers', SupplierController::class)->except('edit');
        Route::patch('suppliers/{supplier}/authorization', [SupplierController::class, 'authorization'])->name('suppliers.authorization');
        $offerRoutes(false);
        Route::get('reports', [OfferReportController::class, 'index'])->name('reports.index');
        Route::patch('reports/{report}', [OfferReportController::class, 'update'])->whereNumber('report')->name('reports.update');
        Route::get('imports/modelo', [CatalogImportController::class, 'template'])->name('imports.template');
        $importRoutes();
    });
});

Route::prefix('api/v1/admin')->name('api.admin.')->middleware(['auth', 'can:access-admin', 'cache.headers:private;no_store'])->group(function () use ($offerRoutes, $importRoutes): void {
    Route::apiResource('suppliers', SupplierController::class);
    Route::patch('suppliers/{supplier}/authorization', [SupplierController::class, 'authorization'])->name('suppliers.authorization');
    $offerRoutes(true);
    $importRoutes();
});
