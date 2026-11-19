<?php

namespace App\Modules\Catfish\Providers;

use Illuminate\Support\ServiceProvider;

class CatfishServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
