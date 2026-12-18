<?php

use App\Modules\Analytics\Http\ContactEventController;
use App\Modules\Analytics\Http\MetricsController;
use App\Modules\Catalog\Http\OfferController;
use App\Modules\Catalog\Http\OfferImageController;
use App\Modules\Catalog\Http\OfferReportController;
use App\Modules\Catalog\Http\PublicCatalogController;
use App\Modules\Catalog\Http\SitemapController;
use App\Modules\Catalog\Import\Http\CatalogImportController;
use App\Modules\Identity\Http\AccountRecoveryController;
use App\Modules\Identity\Http\AdminSessionController;
use App\Modules\Identity\Http\CatalogAccessController;
use App\Modules\Identity\Http\MemberAccountController;
use App\Modules\Search\Http\FeedbackController;
use App\Modules\Search\Http\VisualSearchController;
use App\Modules\Supplier\Http\SupplierController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Foundation', ['appName' => config('app.name'), 'plans' => config('catalog_plans')]);
Route::get('/entrar', [MemberAccountController::class, 'login'])->middleware('guest')->name('member.login');
Route::post('/entrar', [MemberAccountController::class, 'authenticate'])->middleware(['guest', 'throttle:6,1'])->name('member.login.store');
Route::get('/cadastro', [MemberAccountController::class, 'register'])->middleware('guest')->name('member.register');
Route::post('/cadastro', [MemberAccountController::class, 'store'])->middleware(['guest', 'throttle:6,1'])->name('member.register.store');
Route::get('/conta', [MemberAccountController::class, 'show'])->middleware('auth')->name('member.account');
Route::post('/sair', [MemberAccountController::class, 'logout'])->middleware('auth')->name('member.logout');
Route::view('/recuperar-senha', 'member.recovery')->middleware('guest')->name('password.request');
Route::post('/recuperar-senha', [AccountRecoveryController::class, 'sendReset'])->middleware(['guest', 'throttle:6,1'])->name('password.email');
Route::get('/redefinir-senha/{token}', fn (string $token) => view('member.recovery', compact('token')))->middleware('guest')->name('password.reset');
Route::post('/redefinir-senha', [AccountRecoveryController::class, 'reset'])->middleware(['guest', 'throttle:6,1'])->name('password.update');
Route::get('/confirmar-email', fn () => redirect()->route('member.account'))->middleware('auth')->name('verification.notice');
Route::get('/confirmar-email/{id}/{hash}', [AccountRecoveryController::class, 'verify'])->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/confirmar-email', [AccountRecoveryController::class, 'resend'])->middleware(['auth', 'throttle:6,1'])->name('verification.send');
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
        Route::view('/', 'admin.overview')->name('home');
        Route::get('metrics', MetricsController::class)->name('metrics.index');
        Route::get('access', [CatalogAccessController::class, 'index'])->name('access.index');
        Route::post('access/{user}', [CatalogAccessController::class, 'store'])->name('access.store');
        Route::delete('access/{grant}', [CatalogAccessController::class, 'destroy'])->whereNumber('grant')->name('access.destroy');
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
