<?php

namespace App\Modules\WasteBank\Providers;

use Illuminate\Support\ServiceProvider;

class WasteBankServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes.php');
    }
}
