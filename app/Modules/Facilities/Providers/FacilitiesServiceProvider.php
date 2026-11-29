<?php

namespace App\Modules\Facilities\Providers;

use Illuminate\Support\ServiceProvider;

class FacilitiesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
