<?php

namespace Gamino\Panel\Modules\Dashboard\Http\Controllers;

use Gamino\Panel\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function index(): View
    {
        $userModel = Panel::userModel();

        return view('dashboard::index', [
            'totalUsers' => $userModel::count(),
            'recentUsers' => $userModel::latest()->take(5)->get(),
        ]);
    }
}
