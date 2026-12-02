<?php

namespace App\Providers;

use App\Http\Middleware\AppGuard;
use Illuminate\Auth\Events\Logout;
use App\Modules\IdentityAccess\Http\Middleware\EnforceSessionTimeout;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppGuardServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        // Ditaruh di ujung grup web, sesudah sesi dan autentikasi dimulai.
        $router->pushMiddlewareToGroup('web', AppGuard::class);

        // Keluar (atau sesi web berakhir) menghapus penanda aktivitas, sehingga APK tidak bisa
        // masuk-otomatis lagi dengan tokennya sampai pengguna login ulang.
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user !== null) {
                Cache::forget(EnforceSessionTimeout::ACTIVE_KEY.$event->user->getAuthIdentifier());
            }
        });
    }
}
