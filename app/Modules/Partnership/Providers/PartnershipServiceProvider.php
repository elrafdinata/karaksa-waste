<?php

namespace App\Modules\Partnership\Providers;

use Illuminate\Support\ServiceProvider;

class PartnershipServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
