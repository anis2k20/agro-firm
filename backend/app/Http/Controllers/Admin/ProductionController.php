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
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductionController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Production::class);

        $today = now()->toDateString();
        $dateParam = $request->query('date');
        $allDates = $dateParam === 'all';
        $date = $this->resolveDate($dateParam, $today);

        $selectedUnitId = filter_var($request->query('livestock_unit_id'), FILTER_VALIDATE_INT);
        $selectedUnitId = $selectedUnitId === false ? null : $selectedUnitId;
        if ($selectedUnitId !== null && $selectedUnitId <= 0) {
            $selectedUnitId = null;
        }

        $user = $request->user();
        $canVoid = $user->can('rows.void');
        $isBn = app()->getLocale() === 'bn';

        $productions = Production::query()
            ->with(['livestockUnit:id,code', 'product:id,name_bn,name_en,base_unit', 'lot:id,production_id,quantity_remaining'])
            ->when(! $allDates, function ($query) use ($date): void {
                $query->where('produced_on', $date);
            })
            ->when($selectedUnitId !== null, function ($query) use ($selectedUnitId): void {
                $query->where('livestock_unit_id', $selectedUnitId);
            })
            ->orderByDesc('produced_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $listTitle = $allDates
            ? __('admin.productions.all_dates_title')
            : __('admin.productions.list_title', ['date' => Carbon::parse($date)->format('d/m/Y')]);

        return Inertia::render('Productions/Index', [
            'title' => __('admin.productions.title'),
            'hint' => __('admin.productions.quick_hint'),
            'filters' => [
                'date' => $allDates ? 'all' : $date,
                'livestock_unit_id' => $selectedUnitId,
            ],
            'options' => [
                'units' => $this->unitOptions(),
                'products' => $this->productOptions(),
            ],
            'records' => $productions->through(function (Production $production) use ($canVoid, $isBn): array {
                $unit = $production->livestockUnit;
                $product = $production->product;
                $isVoided = $production->isVoided();

                $row = [
                    'id' => $production->getKey(),
                    'produced_on' => $production->produced_on?->format('d/m/Y'),
                    'livestock_unit_code' => $unit?->code,
                    'unit_show_url' => $unit !== null ? route('livestock-units.show', $unit) : null,
                    'product_name' => $product !== null
                        ? ($isBn ? $product->name_bn : $product->name_en)
                        : null,
                    'base_unit_label' => $product?->base_unit?->label(),
                    'quantity' => $production->quantity,
                    'lot_remaining' => $production->lot?->quantity_remaining,
                    'notes' => $production->notes,
                    'is_voided' => $isVoided,
                    'void_reason' => $production->void_reason,
                    'voided_at' => $production->voided_at?->format('d/m/Y H:i'),
                ];

                if ($canVoid && ! $isVoided) {
                    $row['void_url'] = route('productions.void', $production);
                }

                return $row;
            }),
            'today' => $today,
            'can' => [
                'manage' => $user->can('productions.manage'),
                'void' => $canVoid,
            ],
            'urls' => [
                'index' => route('productions.index'),
                'store' => route('productions.store'),
            ],
            'labels' => [
                'quick_entry' => __('admin.productions.quick_entry'),
                'record' => __('admin.productions.record'),
                'list_title' => $listTitle,
                'all_dates' => __('admin.productions.all_dates'),
                'empty' => __('admin.productions.empty'),
                'no_lot_products' => __('admin.productions.no_lot_products'),
                'filter' => __('admin.common.filter'),
                'reset' => __('admin.common.reset'),
                'none' => __('admin.common.none'),
                'active' => __('admin.common.active'),
                'actions' => __('admin.common.actions'),
                'cancel' => __('admin.common.cancel'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
                'date' => __('admin.productions.fields.date'),
                'unit' => __('admin.productions.fields.unit'),
                'product' => __('admin.productions.fields.product'),
                'quantity' => __('admin.productions.fields.quantity'),
                'lot_remaining' => __('admin.productions.fields.lot_remaining'),
                'notes' => __('admin.productions.fields.notes'),
                'status' => __('admin.productions.fields.status'),
                'voided' => __('admin.productions.fields.voided'),
                'void_reason' => __('admin.productions.fields.void_reason'),
                'void_action' => __('admin.productions.fields.void_action'),
            ],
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
