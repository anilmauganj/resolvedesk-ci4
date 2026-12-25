<?php

declare(strict_types=1);

namespace App\Controllers;

final class DashboardController extends BaseController
{
    public function index(): string
    {
        return view('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'activeMenu' => 'dashboard',
            'user' => auth()->user(),
        ]);
    }
}
