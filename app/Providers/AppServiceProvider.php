<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;
use App\Modules\Catalog\Policies\OfferPolicy;
use App\Modules\Supplier\Models\Supplier;
use App\Modules\Supplier\Policies\SupplierPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->isAdministrator());
        Gate::policy(Offer::class, OfferPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);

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
