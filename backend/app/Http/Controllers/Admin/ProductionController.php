<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Production\RecordProduction;
use App\Actions\Production\VoidProduction;
use App\Enums\StockMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductionRequest;
use App\Http\Requests\Admin\VoidProductionRequest;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Production;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Production::class);

        $today = now()->toDateString();
        $dateParam = $request->query('date');
        $allDates = $dateParam === 'all';
        $date = $this->resolveDate($dateParam, $today);

        $selectedUnitId = filter_var($request->query('livestock_unit_id'), FILTER_VALIDATE_INT);
        $selectedUnitId = $selectedUnitId === false ? null : $selectedUnitId;

        $productions = Production::query()
            ->with(['livestockUnit', 'product', 'lot', 'creator', 'voider'])
            ->when(! $allDates, function ($query) use ($date): void {
                $query->where('produced_on', $date);
            })
            ->when($selectedUnitId !== null && $selectedUnitId > 0, function ($query) use ($selectedUnitId): void {
                $query->where('livestock_unit_id', $selectedUnitId);
            })
            ->orderByDesc('produced_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.productions.index', [
            'productions' => $productions,
            'unitOptions' => $this->unitOptions(),
            'productOptions' => $this->productOptions(),
            'today' => $today,
            'date' => $allDates ? 'all' : $date,
            'selectedUnitId' => $selectedUnitId,
            'canManage' => $request->user()->can('productions.manage'),
            'canVoid' => $request->user()->can('rows.void'),
        ]);
    }

    public function store(StoreProductionRequest $request, RecordProduction $action): RedirectResponse
    {
        $this->authorize('create', Production::class);

        $action->handle($request->validated());

        return redirect()
            ->route('productions.index')
            ->with('status', __('admin.messages.production_created'));
    }

    public function void(
        VoidProductionRequest $request,
        Production $production,
        VoidProduction $action,
    ): RedirectResponse {
        $this->authorize('void', $production);

        $action->handle($production, $request->validated()['void_reason']);

        return redirect()
            ->route('productions.index')
            ->with('status', __('admin.messages.production_voided'));
    }

    /**
     * Accepts a real ISO date, the literal "all", or nothing (today's list).
     */
    private function resolveDate(mixed $value, string $today): string
    {
        if (! is_string($value) || $value === '') {
            return $today;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            return $today;
        }

        return $value;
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
     * Only lot-mode products keep stock lots; direct products are sold from a unit.
     *
     * @return array<int, string>
     */
    private function productOptions(): array
    {
        $locale = app()->getLocale();

        return Product::query()
            ->where('stock_mode', StockMode::Lot->value)
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get(['id', 'name_bn', 'name_en', 'base_unit'])
            ->mapWithKeys(fn (Product $product): array => [
                $product->getKey() => ($locale === 'bn' ? $product->name_bn : $product->name_en)
                    .' ('.$product->base_unit->label().')',
            ])
            ->all();
    }
}
