<?php

namespace App\Modules\IdentityAccess\Providers;

use App\Models\User;
use App\Modules\IdentityAccess\Http\Middleware\EnforceSessionTimeout;
use App\Modules\IdentityAccess\Http\Middleware\EnsurePasswordChanged;
use App\Modules\IdentityAccess\Http\Middleware\EnsureTwoFactorVerified;
use App\Modules\IdentityAccess\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class IdentityAccessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Ability berformat "modul.aksi" (contoh: users.view, finance.approve)
        // diputuskan dari izin role pengguna. Ability lain (nama method Policy
        // seperti "view" atau "update") tidak disentuh dan tetap ditangani Policy.
        Gate::before(function (?User $user, string $ability) {
            if (! preg_match('/^[a-z_]+\.[a-z_]+$/', $ability)) {
                return null;
            }

            return $user?->hasPermission($ability) ?? false;
        });

        // Urutan penting: bahasa, timeout sesi, lalu 2FA (identitas harus terbukti dulu),
        // baru paksa ganti password.
        $router = $this->app->make('router');
        $router->pushMiddlewareToGroup('web', SetLocale::class);
        $router->pushMiddlewareToGroup('web', EnforceSessionTimeout::class);
        $router->pushMiddlewareToGroup('web', EnsureTwoFactorVerified::class);
        $router->pushMiddlewareToGroup('web', EnsurePasswordChanged::class);

        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
