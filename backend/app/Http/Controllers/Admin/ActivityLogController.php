<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        $this->authorize('activity_log.view');

        $activities = Activity::query()
            ->with('causer')
            ->latest('id')
            ->paginate(20);

        return view('admin.activity-log.index', compact('activities'));
    }
}
