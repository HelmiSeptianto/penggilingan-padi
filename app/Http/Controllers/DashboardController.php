<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user()->load('role');

        return view('dashboard', [
            'user' => $user,
            'canViewFinance' => $user->hasRole(['admin', 'kasir']),
            'dashboard' => $dashboard->forUser($user),
        ]);
    }
}
