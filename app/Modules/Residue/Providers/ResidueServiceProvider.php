<?php

namespace App\Modules\Residue\Providers;

use Illuminate\Support\ServiceProvider;

class ResidueServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
