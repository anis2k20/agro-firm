<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWaterLogRequest;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\WaterLog;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class WaterLogController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', WaterLog::class);

        $logs = WaterLog::query()
            ->with(['pond:id,name', 'livestockUnit:id,code', 'creator:id,name'])
            ->orderByDesc('logged_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('WaterLogs/Index', [
            'title' => __('admin.water_logs.title'),
            'hint' => __('admin.water_logs.quick_hint'),
            'options' => [
                'ponds' => Pond::query()->orderBy('name')->pluck('name', 'id')->all(),
                'units' => LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all(),
            ],
            'records' => $logs->through(function (WaterLog $log): array {
                $unit = $log->livestockUnit;

                return [
                    'id' => $log->getKey(),
                    'logged_on' => $log->logged_on?->format('d/m/Y'),
                    'pond_name' => $log->pond?->name,
                    'livestock_unit_code' => $unit?->code,
                    'unit_show_url' => $unit !== null ? route('livestock-units.show', $unit) : null,
                    'ph' => $log->ph,
                    'temperature_c' => $log->temperature_c,
                    'dissolved_oxygen' => $log->dissolved_oxygen,
                    'notes' => $log->notes,
                    'created_by_name' => $log->creator?->name,
                ];
            }),
            'today' => now()->toDateString(),
            'can' => [
                'manage' => $request->user()->can('water_logs.manage'),
            ],
            'urls' => [
                'index' => route('water-logs.index'),
                'store' => route('water-logs.store'),
            ],
            'labels' => [
                'quick_entry' => __('admin.water_logs.quick_entry'),
                'record' => __('admin.water_logs.record'),
                'list_title' => __('admin.water_logs.list_title'),
                'empty' => __('admin.water_logs.empty'),
                'date' => __('admin.water_logs.fields.date'),
                'pond' => __('admin.water_logs.fields.pond'),
                'unit' => __('admin.water_logs.fields.unit'),
                'ph' => __('admin.water_logs.fields.ph'),
                'temperature' => __('admin.water_logs.fields.temperature'),
                'dissolved_oxygen' => __('admin.water_logs.fields.dissolved_oxygen'),
                'notes' => __('admin.water_logs.fields.notes'),
                'created_by' => __('admin.water_logs.fields.created_by'),
                'none' => __('admin.common.none'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
            ],
        ]);
    }

    public function store(StoreWaterLogRequest $request): RedirectResponse
    {
        $this->authorize('create', WaterLog::class);

        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $log = WaterLog::create([
                'pond_id' => (int) $data['pond_id'],
                'livestock_unit_id' => isset($data['livestock_unit_id'])
                    ? (int) $data['livestock_unit_id']
                    : null,
                'logged_on' => $data['logged_on'],
                'ph' => $data['ph'] ?? null,
                'temperature_c' => $data['temperature_c'] ?? null,
                'dissolved_oxygen' => $data['dissolved_oxygen'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            AuditLogger::log(
                'water_logs.created',
                $log,
                [],
                $this->auditPayload($log),
            );
        });

        return redirect()
            ->route('water-logs.index')
            ->with('status', __('admin.messages.water_log_created'));
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
