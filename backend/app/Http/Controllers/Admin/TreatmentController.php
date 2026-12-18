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
use Illuminate\View\View;

class TreatmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Treatment::class);

        $selectedUnitId = filter_var($request->query('livestock_unit_id'), FILTER_VALIDATE_INT);
        $selectedUnitId = $selectedUnitId === false ? null : $selectedUnitId;
        $canSeeCosts = $request->user()->can('reports.profit');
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
            ->with(['livestockUnit', 'item', 'voider'])
            ->when($selectedUnitId !== null && $selectedUnitId > 0, function ($query) use ($selectedUnitId): void {
                $query->where('livestock_unit_id', $selectedUnitId);
            })
            ->orderByDesc('given_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.treatments.index', [
            'treatments' => $treatments,
            'unitOptions' => $this->unitOptions(),
            'itemOptions' => $this->itemOptions(),
            'kindOptions' => TreatmentKind::options(),
            'withdrawalOptions' => WithdrawalType::options(),
            'today' => now()->toDateString(),
            'selectedUnitId' => $selectedUnitId,
            'canManage' => $request->user()->can('treatments.manage'),
            'canVoid' => $request->user()->can('rows.void'),
            'canSeeCosts' => $canSeeCosts,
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
