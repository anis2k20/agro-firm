<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $canSeeMoney = $user->can('reports.profit');

        return view('admin.dashboard', [
            'user' => $user,
            'role' => $user->getRoleNames()->first(),
            'dashboard' => $this->dashboard->summary($canSeeMoney),
            'canSeeMoney' => $canSeeMoney,
        ]);
    }
}
