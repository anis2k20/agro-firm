<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Usage\RecordFeeding;
use App\Actions\Usage\VoidFeeding;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFeedingRequest;
use App\Http\Requests\Admin\VoidFeedingRequest;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class FeedingController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Feeding::class);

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
            'fed_on',
            'quantity',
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

        $feedings = Feeding::query()
            ->select($columns)
            ->with([
                'livestockUnit:id,code',
                'item:id,name_bn,name_en',
            ])
            ->when($selectedUnitId !== null, function ($query) use ($selectedUnitId): void {
                $query->where('livestock_unit_id', $selectedUnitId);
            })
            ->orderByDesc('fed_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $labels = [
            'quick_entry' => __('admin.feedings.quick_entry'),
            'record' => __('admin.feedings.record'),
            'list_title' => __('admin.feedings.list_title'),
            'empty' => __('admin.feedings.empty'),
            'filter' => __('admin.common.filter'),
            'reset' => __('admin.common.reset'),
            'none' => __('admin.common.none'),
            'active' => __('admin.common.active'),
            'actions' => __('admin.common.actions'),
            'previous' => __('admin.common.previous'),
            'next' => __('admin.common.next'),
            'date' => __('admin.feedings.fields.date'),
            'unit' => __('admin.feedings.fields.unit'),
            'item' => __('admin.feedings.fields.item'),
            'quantity' => __('admin.feedings.fields.quantity'),
            'notes' => __('admin.feedings.fields.notes'),
            'status' => __('admin.feedings.fields.status'),
            'voided' => __('admin.feedings.fields.voided'),
            'void_reason' => __('admin.feedings.fields.void_reason'),
            'void_action' => __('admin.feedings.fields.void_action'),
        ];

        if ($canSeeCosts) {
            $labels['unit_cost'] = __('admin.feedings.fields.unit_cost');
            $labels['total_cost'] = __('admin.feedings.fields.total_cost');
        }

        return Inertia::render('Feedings/Index', [
            'title' => __('admin.feedings.title'),
            'hint' => __('admin.feedings.quick_hint'),
            'filters' => ['livestock_unit_id' => $selectedUnitId],
            'options' => [
                'units' => $this->unitOptions(),
                'items' => $this->itemOptions(),
            ],
            'records' => $feedings->through(function (Feeding $feeding) use ($canSeeCosts, $canVoid, $isBn): array {
                $unit = $feeding->livestockUnit;
                $item = $feeding->item;
                $isVoided = $feeding->isVoided();

                $row = [
                    'id' => $feeding->getKey(),
                    'fed_on' => $feeding->fed_on?->format('d/m/Y'),
                    'livestock_unit_code' => $unit?->code,
                    'unit_show_url' => $unit !== null ? route('livestock-units.show', $unit) : null,
                    'item_name' => $item !== null
                        ? ($isBn ? $item->name_bn : $item->name_en)
                        : null,
                    'quantity' => $feeding->quantity,
                    'notes' => $feeding->notes,
                    'is_voided' => $isVoided,
                    'void_reason' => $feeding->void_reason,
                    'voided_at' => $feeding->voided_at?->format('d/m/Y H:i'),
                ];

                if ($canSeeCosts) {
                    $row['unit_cost'] = $feeding->unit_cost;
                    $row['total_cost'] = $feeding->total_cost;
                }

                if ($canVoid && ! $isVoided) {
                    $row['void_url'] = route('feedings.void', $feeding);
                }

                return $row;
            }),
            'today' => now()->toDateString(),
            'can' => [
                'manage' => $user->can('feedings.manage'),
                'void' => $canVoid,
                'see_costs' => $canSeeCosts,
            ],
            'urls' => [
                'index' => route('feedings.index'),
                'store' => route('feedings.store'),
            ],
            'labels' => $labels,
        ]);
    }

    public function store(StoreFeedingRequest $request, RecordFeeding $action): RedirectResponse
    {
        $this->authorize('create', Feeding::class);

        $action->handle($request->validated());

        return redirect()
            ->route('feedings.index')
            ->with('status', __('admin.messages.feeding_created'));
    }

    public function void(
        VoidFeedingRequest $request,
        Feeding $feeding,
        VoidFeeding $action,
    ): RedirectResponse {
        $this->authorize('void', $feeding);

        $action->handle($feeding, $request->validated()['void_reason']);

        return redirect()
            ->route('feedings.index')
            ->with('status', __('admin.messages.feeding_voided'));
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
