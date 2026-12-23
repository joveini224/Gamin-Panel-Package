<?php

namespace Gamino\Panel\Modules\Dashboard\Http\Controllers;

use Gamino\Panel\Modules\Dashboard\Support\DashboardRegistry;
use Gamino\Panel\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function index(DashboardRegistry $registry): View
    {
        $userModel = Panel::userModel();

        return view('dashboard::index', [
            'stats' => $registry->stats(),
            'widgets' => $registry->widgets(),
            'totalUsers' => $userModel::count(),
            'recentUsers' => $userModel::latest()->take(5)->get(),
        ]);
    }
}
