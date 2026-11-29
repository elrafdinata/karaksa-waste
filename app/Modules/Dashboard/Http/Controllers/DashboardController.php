<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Dashboard\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('roles', 'primaryRole');

        return view('dashboard', ['user' => $user] + $this->dashboard->build($user));
    }
}
