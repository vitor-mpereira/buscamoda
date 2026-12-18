<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Policies\OfferPolicy;
use App\Modules\Identity\Actions\CatalogAccess;
use App\Modules\Search\Application\EmbeddingProvider;
use App\Modules\Search\Infrastructure\HttpEmbeddingProvider;
use App\Modules\Supplier\Models\Supplier;
use App\Modules\Supplier\Policies\SupplierPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EmbeddingProvider::class, HttpEmbeddingProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Inertia::share('isAdmin', fn (): bool => auth()->user()?->isAdministrator() ?? false);
        Gate::define('access-admin', fn (User $user): bool => $user->isAdministrator());
        Gate::define('access-catalog', fn (User $user): bool => app(CatalogAccess::class)->allows($user));
        Gate::policy(Offer::class, OfferPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);

        RateLimiter::for('catalog-search', fn (Request $request): Limit => Limit::perMinute(max(1, (int) config('catalog.text_search_per_minute')))
            ->by($request->ip() ?? 'unknown')
            ->response(fn (Request $request, array $headers) => response()->json([
                'message' => 'Você atingiu o limite de buscas. Tente novamente em instantes.',
            ], 429, $headers)));

        RateLimiter::for('visual-search-upload', function (Request $request): array {
            $ip = $request->ip() ?? 'unknown';

            return [
                Limit::perMinute(max(1, config()->integer('visual_search.uploads_per_minute')))->by('minute:'.$ip),
                Limit::perDay(max(1, config()->integer('visual_search.uploads_per_day')))->by('day:'.$ip),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request): array {
            $email = $request->input('email');
            $login = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(6)->by('login:'.hash('sha256', $login.'|'.$request->ip())),
            ];
        });
    }
}
