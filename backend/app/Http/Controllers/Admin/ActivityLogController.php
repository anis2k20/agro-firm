<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ActivityLogController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('activity_log.view');

        $activities = Activity::query()
            ->with('causer')
            ->latest('id')
            ->paginate(20)
            ->through(fn (Activity $activity): array => [
                'id' => $activity->id,
                'date' => $activity->created_at?->format('d/m/Y H:i'),
                'event' => $activity->event,
                'actor' => $activity->causer?->name,
                'subject_type' => $activity->subject_type !== null ? Str::afterLast($activity->subject_type, '\\') : null,
                'subject_id' => $activity->subject_id,
                'ip_address' => $activity->ip_address,
                'old_values' => $activity->old_values ?? [],
                'new_values' => $activity->new_values ?? [],
            ]);

        return Inertia::render('ActivityLog/Index', [
            'title' => __('admin.activity_log.title'),
            'records' => $activities,
            'labels' => [
                'date' => __('admin.activity_log.date'),
                'event' => __('admin.activity_log.event'),
                'actor' => __('admin.activity_log.actor'),
                'subject' => __('admin.activity_log.subject'),
                'ip' => __('admin.activity_log.ip'),
                'changes' => __('admin.activity_log.changes'),
                'old' => __('admin.activity_log.old'),
                'new' => __('admin.activity_log.new'),
                'system' => __('admin.activity_log.system'),
                'no_entries' => __('admin.activity_log.no_entries'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
            ],
        ]);
    }
}
