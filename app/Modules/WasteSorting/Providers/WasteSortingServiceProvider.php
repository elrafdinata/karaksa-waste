<?php

namespace App\Modules\WasteSorting\Providers;

use Illuminate\Support\ServiceProvider;

class WasteSortingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
