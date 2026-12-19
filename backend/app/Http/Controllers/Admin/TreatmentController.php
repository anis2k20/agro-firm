<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Usage\RecordTreatment;
use App\Actions\Usage\VoidTreatment;
use App\Enums\TreatmentKind;
use App\Enums\WithdrawalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTreatmentRequest;
use App\Http\Requests\Admin\VoidTreatmentRequest;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Treatment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TreatmentController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Treatment::class);

        $selectedUnitId = filter_var($request->query('livestock_unit_id'), FILTER_VALIDATE_INT);
        $selectedUnitId = $selectedUnitId === false ? null : $selectedUnitId;
        if ($selectedUnitId !== null && $selectedUnitId <= 0) {
            $selectedUnitId = null;
        }

        $user = $request->user();
        $canSeeCosts = $user->can('reports.profit');
        $canVoid = $user->can('rows.void');
        $isBn = app()->getLocale() === 'bn';

        $columns = [
            'id',
            'livestock_unit_id',
            'item_id',
            'kind',
            'given_on',
            'dose_text',
            'quantity',
            'withdrawal_until',
            'withdrawal_applies_to',
            'next_due_on',
            'notes',
            'voided_at',
            'void_reason',
            'voided_by',
            'created_by',
        ];

        if ($canSeeCosts) {
            $columns[] = 'unit_cost';
            $columns[] = 'total_cost';
        }

        $treatments = Treatment::query()
            ->select($columns)
            ->with([
                'livestockUnit:id,code',
                'item:id,name_bn,name_en',
            ])
            ->when($selectedUnitId !== null, function ($query) use ($selectedUnitId): void {
                $query->where('livestock_unit_id', $selectedUnitId);
            })
            ->orderByDesc('given_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $labels = [
            'quick_entry' => __('admin.treatments.quick_entry'),
            'record' => __('admin.treatments.record'),
            'list_title' => __('admin.treatments.list_title'),
            'empty' => __('admin.treatments.empty'),
            'filter' => __('admin.common.filter'),
            'reset' => __('admin.common.reset'),
            'none' => __('admin.common.none'),
            'active' => __('admin.common.active'),
            'actions' => __('admin.common.actions'),
            'previous' => __('admin.common.previous'),
            'next' => __('admin.common.next'),
            'kind' => __('admin.treatments.fields.kind'),
            'date' => __('admin.treatments.fields.date'),
            'unit' => __('admin.treatments.fields.unit'),
            'item' => __('admin.treatments.fields.item'),
            'dose_text' => __('admin.treatments.fields.dose_text'),
            'quantity' => __('admin.treatments.fields.quantity'),
            'withdrawal_until' => __('admin.treatments.fields.withdrawal_until'),
            'withdrawal_applies_to' => __('admin.treatments.fields.withdrawal_applies_to'),
            'next_due_on' => __('admin.treatments.fields.next_due_on'),
            'notes' => __('admin.treatments.fields.notes'),
            'status' => __('admin.treatments.fields.status'),
            'voided' => __('admin.treatments.fields.voided'),
            'void_reason' => __('admin.treatments.fields.void_reason'),
            'void_action' => __('admin.treatments.fields.void_action'),
        ];

        if ($canSeeCosts) {
            $labels['unit_cost'] = __('admin.treatments.fields.unit_cost');
            $labels['total_cost'] = __('admin.treatments.fields.total_cost');
        }

        return Inertia::render('Treatments/Index', [
            'title' => __('admin.treatments.title'),
            'hint' => __('admin.treatments.quick_hint'),
            'filters' => ['livestock_unit_id' => $selectedUnitId],
            'options' => [
                'units' => $this->unitOptions(),
                'items' => $this->itemOptions(),
                'kinds' => TreatmentKind::options(),
                'withdrawals' => WithdrawalType::options(),
            ],
            'records' => $treatments->through(function (Treatment $treatment) use ($canSeeCosts, $canVoid, $isBn): array {
                $unit = $treatment->livestockUnit;
                $item = $treatment->item;
                $isVoided = $treatment->isVoided();
                $withdrawalLabels = [];

                foreach ((array) ($treatment->withdrawal_applies_to ?? []) as $type) {
                    $enum = WithdrawalType::tryFrom((string) $type);
                    if ($enum !== null) {
                        $withdrawalLabels[] = $enum->label();
                    }
                }

                $row = [
                    'id' => $treatment->getKey(),
                    'given_on' => $treatment->given_on?->format('d/m/Y'),
                    'livestock_unit_code' => $unit?->code,
                    'unit_show_url' => $unit !== null ? route('livestock-units.show', $unit) : null,
                    'item_name' => $item !== null
                        ? ($isBn ? $item->name_bn : $item->name_en)
                        : null,
                    'kind' => $treatment->kind?->value,
                    'kind_label' => $treatment->kind?->label(),
                    'dose_text' => $treatment->dose_text,
                    'quantity' => $treatment->quantity,
                    'withdrawal_until' => $treatment->withdrawal_until?->format('d/m/Y'),
                    'withdrawal_labels' => $withdrawalLabels,
                    'next_due_on' => $treatment->next_due_on?->format('d/m/Y'),
                    'notes' => $treatment->notes,
                    'is_voided' => $isVoided,
                    'void_reason' => $treatment->void_reason,
                    'voided_at' => $treatment->voided_at?->format('d/m/Y H:i'),
                ];

                if ($canSeeCosts) {
                    $row['unit_cost'] = $treatment->unit_cost;
                    $row['total_cost'] = $treatment->total_cost;
                }

                if ($canVoid && ! $isVoided) {
                    $row['void_url'] = route('treatments.void', $treatment);
                }

                return $row;
            }),
            'today' => now()->toDateString(),
            'can' => [
                'manage' => $user->can('treatments.manage'),
                'void' => $canVoid,
                'see_costs' => $canSeeCosts,
            ],
            'urls' => [
                'index' => route('treatments.index'),
                'store' => route('treatments.store'),
            ],
            'labels' => $labels,
        ]);
    }

    public function store(StoreTreatmentRequest $request, RecordTreatment $action): RedirectResponse
    {
        $this->authorize('create', Treatment::class);

        $action->handle($request->validated());

        return redirect()
            ->route('treatments.index')
            ->with('status', __('admin.messages.treatment_created'));
    }

    public function void(
        VoidTreatmentRequest $request,
        Treatment $treatment,
        VoidTreatment $action,
    ): RedirectResponse {
        $this->authorize('void', $treatment);

        $action->handle($treatment, $request->validated()['void_reason']);

        return redirect()
            ->route('treatments.index')
            ->with('status', __('admin.messages.treatment_voided'));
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
            ->get(['id', 'name_bn', 'name_en', 'unit'])
            ->mapWithKeys(fn (Item $item): array => [
                $item->getKey() => ($locale === 'bn' ? $item->name_bn : $item->name_en)
                    .' ('.$item->unit->label().')',
            ])
            ->all();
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
}
