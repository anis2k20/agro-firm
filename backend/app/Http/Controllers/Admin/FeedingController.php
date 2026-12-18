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
use Illuminate\View\View;

class FeedingController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Feeding::class);

        $selectedUnitId = filter_var($request->query('livestock_unit_id'), FILTER_VALIDATE_INT);
        $selectedUnitId = $selectedUnitId === false ? null : $selectedUnitId;
        $canSeeCosts = $request->user()->can('reports.profit');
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
            ->with(['livestockUnit', 'item', 'voider'])
            ->when($selectedUnitId !== null && $selectedUnitId > 0, function ($query) use ($selectedUnitId): void {
                $query->where('livestock_unit_id', $selectedUnitId);
            })
            ->orderByDesc('fed_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.feedings.index', [
            'feedings' => $feedings,
            'unitOptions' => $this->unitOptions(),
            'itemOptions' => $this->itemOptions(),
            'today' => now()->toDateString(),
            'selectedUnitId' => $selectedUnitId,
            'canManage' => $request->user()->can('feedings.manage'),
            'canVoid' => $request->user()->can('rows.void'),
            'canSeeCosts' => $canSeeCosts,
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
