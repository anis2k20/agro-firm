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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class VaccineScheduleController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', VaccineSchedule::class);

        $user = $request->user();
        $canManage = $user->can('treatments.manage');
        $isBn = app()->getLocale() === 'bn';

        $schedules = VaccineSchedule::query()
            ->with([
                'livestockUnit:id,code',
                'item:id,name_bn,name_en',
            ])
            ->orderBy('due_on')
            ->orderBy('id')
            ->paginate(25);

        return Inertia::render('VaccineSchedules/Index', [
            'title' => __('admin.vaccine_schedules.title'),
            'hint' => __('admin.vaccine_schedules.create_hint'),
            'options' => [
                'units' => $this->unitOptions(),
                'items' => $this->itemOptions(),
            ],
            'records' => $schedules->through(function (VaccineSchedule $schedule) use ($canManage, $isBn): array {
                $unit = $schedule->livestockUnit;
                $item = $schedule->item;
                $status = $schedule->status;

                $row = [
                    'id' => $schedule->getKey(),
                    'livestock_unit_code' => $unit?->code,
                    'unit_show_url' => $unit !== null ? route('livestock-units.show', $unit) : null,
                    'title' => $schedule->title,
                    'item_name' => $item !== null
                        ? ($isBn ? $item->name_bn : $item->name_en)
                        : null,
                    'due_on' => $schedule->due_on?->format('d/m/Y'),
                    'status' => $status->value,
                    'status_label' => $status->label(),
                ];

                if ($canManage && $status === VaccineScheduleStatus::Pending) {
                    $row['status_url'] = route('vaccine-schedules.status', $schedule);
                }

                return $row;
            }),
            'today' => now()->toDateString(),
            'can' => [
                'manage' => $canManage,
            ],
            'urls' => [
                'index' => route('vaccine-schedules.index'),
                'store' => route('vaccine-schedules.store'),
            ],
            'labels' => [
                'new' => __('admin.vaccine_schedules.new'),
                'list_title' => __('admin.vaccine_schedules.list_title'),
                'empty' => __('admin.vaccine_schedules.empty'),
                'unit' => __('admin.vaccine_schedules.fields.unit'),
                'item' => __('admin.vaccine_schedules.fields.item'),
                'title' => __('admin.vaccine_schedules.fields.title'),
                'due_on' => __('admin.vaccine_schedules.fields.due_on'),
                'status' => __('admin.vaccine_schedules.fields.status'),
                'mark_done' => __('admin.vaccine_schedules.fields.mark_done'),
                'mark_skipped' => __('admin.vaccine_schedules.fields.mark_skipped'),
                'no_item' => __('admin.vaccine_schedules.fields.no_item'),
                'actions' => __('admin.common.actions'),
                'save' => __('admin.common.save'),
                'none' => __('admin.common.none'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
            ],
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
