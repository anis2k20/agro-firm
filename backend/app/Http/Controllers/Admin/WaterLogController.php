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
use Illuminate\View\View;

class WaterLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', WaterLog::class);

        $logs = WaterLog::query()
            ->with(['pond', 'livestockUnit', 'creator'])
            ->orderByDesc('logged_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.water-logs.index', [
            'logs' => $logs,
            'pondOptions' => Pond::query()->orderBy('name')->pluck('name', 'id')->all(),
            'unitOptions' => LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all(),
            'today' => now()->toDateString(),
            'canManage' => $request->user()->can('water_logs.manage'),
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
