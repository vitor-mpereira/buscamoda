<?php

use App\Http\Middleware\RequireCatalogAccess;
use App\Http\Middleware\ResponseHeaders;
use App\Modules\Catalog\Console\ExpireOffers;
use App\Modules\Catalog\Console\PurgeOfferMedia;
use App\Modules\Identity\Console\CreateAdministrator;
use App\Modules\Search\Console\PurgeVisualSearches;
use App\Modules\Search\Console\QueueImageIndexing;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Inertia\Middleware as InertiaMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([CreateAdministrator::class, ExpireOffers::class, PurgeOfferMedia::class, QueueImageIndexing::class, PurgeVisualSearches::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(ResponseHeaders::class);
        $middleware->web(append: [RequireCatalogAccess::class, InertiaMiddleware::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireCatalogAccess::class);
        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('admin', 'admin/*') ? 'admin.login' : 'member.login'));
        $middleware->redirectUsersTo(fn () => route(auth()->user()?->isAdministrator() ? 'admin.suppliers.index' : 'member.account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['authorization_reference']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
