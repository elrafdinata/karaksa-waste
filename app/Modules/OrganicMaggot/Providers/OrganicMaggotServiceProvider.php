<?php

namespace App\Modules\OrganicMaggot\Providers;

use Illuminate\Support\ServiceProvider;

class OrganicMaggotServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
