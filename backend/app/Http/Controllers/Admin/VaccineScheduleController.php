<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VaccineScheduleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVaccineScheduleRequest;
use App\Http\Requests\Admin\UpdateVaccineScheduleStatusRequest;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Treatment;
use App\Models\VaccineSchedule;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VaccineScheduleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', VaccineSchedule::class);

        $schedules = VaccineSchedule::query()
            ->with(['livestockUnit', 'item', 'creator'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->paginate(25);

        return view('admin.vaccine-schedules.index', [
            'schedules' => $schedules,
            'unitOptions' => $this->unitOptions(),
            'itemOptions' => $this->itemOptions(),
            'today' => now()->toDateString(),
            'canManage' => auth()->user()?->can('treatments.manage') ?? false,
        ]);
    }

    public function store(StoreVaccineScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', VaccineSchedule::class);

        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $schedule = VaccineSchedule::create([
                'livestock_unit_id' => (int) $data['livestock_unit_id'],
                'item_id' => isset($data['item_id']) ? (int) $data['item_id'] : null,
                'title' => $data['title'],
                'due_on' => $data['due_on'],
                'status' => VaccineScheduleStatus::Pending->value,
                'treatment_id' => null,
                'created_by' => auth()->id(),
            ]);

            AuditLogger::log(
                'vaccine_schedules.created',
                $schedule,
                [],
                $this->auditPayload($schedule),
            );
        });

        return redirect()
            ->route('vaccine-schedules.index')
            ->with('status', __('admin.messages.vaccine_schedule_created'));
    }

    public function updateStatus(
        UpdateVaccineScheduleStatusRequest $request,
        VaccineSchedule $vaccineSchedule,
    ): RedirectResponse {
        $this->authorize('update', $vaccineSchedule);

        $data = $request->validated();

        DB::transaction(function () use ($vaccineSchedule, $data): void {
            $locked = VaccineSchedule::query()
                ->whereKey($vaccineSchedule->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VaccineScheduleStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => __('admin.vaccine_schedules.errors.already_resolved'),
                ]);
            }

            if (isset($data['treatment_id'])) {
                $treatment = Treatment::query()
                    ->whereKey($data['treatment_id'])
                    ->where('livestock_unit_id', $locked->livestock_unit_id)
                    ->first();

                if ($treatment === null) {
                    throw ValidationException::withMessages([
                        'treatment_id' => __('admin.vaccine_schedules.errors.treatment_unit_mismatch'),
                    ]);
                }
            }

            $oldValues = $this->auditPayload($locked);

            $locked->status = $data['status'];
            if (array_key_exists('treatment_id', $data)) {
                $locked->treatment_id = $data['treatment_id'];
            }
            $locked->save();

            AuditLogger::log(
                'vaccine_schedules.updated',
                $locked,
                $oldValues,
                $this->auditPayload($locked),
            );
        });

        return redirect()
            ->route('vaccine-schedules.index')
            ->with('status', __('admin.messages.vaccine_schedule_updated'));
    }

    /**
     * @return array<int, string>
     */
    private function unitOptions(): array
    {
        return LivestockUnit::query()
            ->orderBy('code')
            ->pluck('code', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function itemOptions(): array
    {
        $locale = app()->getLocale();

        return Item::query()
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get(['id', 'name_bn', 'name_en'])
            ->mapWithKeys(fn (Item $item): array => [
                $item->getKey() => $locale === 'bn' ? $item->name_bn : $item->name_en,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
