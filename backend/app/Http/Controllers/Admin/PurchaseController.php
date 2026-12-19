<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Stock\RecordPurchase;
use App\Actions\Stock\VoidPurchase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePurchaseRequest;
use App\Http\Requests\Admin\VoidPurchaseRequest;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PurchaseController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Purchase::class);

        $search = trim((string) $request->query('q', ''));

        $purchases = Purchase::query()
            ->with('supplier')
            ->withCount('items')
            ->when($search !== '', fn ($query) => $query->where('purchase_no', 'like', '%'.$search.'%'))
            ->orderByDesc('purchased_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Purchases/Index', [
            'title' => __('admin.purchases.title'),
            'filters' => ['q' => $search],
            'records' => $purchases->through(fn (Purchase $purchase): array => [
                'id' => $purchase->id,
                'purchase_no' => $purchase->purchase_no,
                'supplier_name' => $purchase->supplier?->name,
                'purchased_on' => $purchase->purchased_on?->format('d/m/Y'),
                'items_count' => (int) ($purchase->items_count ?? 0),
                'total' => $purchase->total,
                'paid_amount' => $purchase->paid_amount,
                'is_voided' => $purchase->isVoided(),
                'show_url' => route('purchases.show', $purchase),
            ]),
            'can' => [
                'create' => $request->user()->can('purchases.manage'),
            ],
            'urls' => [
                'index' => route('purchases.index'),
                'create' => route('purchases.create'),
            ],
            'labels' => [
                'new' => __('admin.purchases.new'),
                'search' => __('admin.purchases.filters.search'),
                'reset' => __('admin.common.reset'),
                'purchase_no' => __('admin.purchases.fields.purchase_no'),
                'supplier' => __('admin.purchases.fields.supplier'),
                'purchased_on' => __('admin.purchases.fields.purchased_on'),
                'item' => __('admin.purchases.fields.item'),
                'total' => __('admin.purchases.fields.total'),
                'paid_amount' => __('admin.purchases.fields.paid_amount'),
                'status' => __('admin.purchases.fields.status'),
                'voided' => __('admin.purchases.fields.voided'),
                'active' => __('admin.common.active'),
                'actions' => __('admin.common.actions'),
                'view' => __('admin.common.view'),
                'no_records' => __('admin.common.no_records'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
            ],
        ]);
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Purchase::class);

        return Inertia::render('Purchases/Create', [
            'title' => __('admin.purchases.create_title'),
            'hint' => __('admin.purchases.create_hint'),
            'options' => [
                'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id')->all(),
                'items' => $this->itemOptions(),
            ],
            'today' => now()->toDateString(),
            'defaults' => [
                'purchased_on' => now()->toDateString(),
                'paid_amount' => '0.00',
            ],
            'urls' => [
                'store' => route('purchases.store'),
                'index' => route('purchases.index'),
            ],
            'labels' => [
                'summary' => __('admin.purchases.sections.summary'),
                'items' => __('admin.purchases.sections.items'),
                'supplier' => __('admin.purchases.fields.supplier'),
                'purchased_on' => __('admin.purchases.fields.purchased_on'),
                'paid_amount' => __('admin.purchases.fields.paid_amount'),
                'notes' => __('admin.purchases.fields.notes'),
                'item' => __('admin.purchases.fields.item'),
                'quantity' => __('admin.purchases.fields.quantity'),
                'unit_price' => __('admin.purchases.fields.unit_price'),
                'add_item' => __('admin.purchases.fields.add_item'),
                'none' => __('admin.common.none'),
                'delete' => __('admin.common.delete'),
                'save' => __('admin.common.save'),
                'cancel' => __('admin.common.cancel'),
                'back' => __('admin.common.back'),
            ],
        ]);
    }

    public function store(StorePurchaseRequest $request, RecordPurchase $action): RedirectResponse
    {
        $this->authorize('create', Purchase::class);

        $purchase = $action->handle($request->validated());

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('status', __('admin.messages.purchase_created'));
    }

    public function show(Purchase $purchase, Request $request): InertiaResponse
    {
        $this->authorize('view', $purchase);

        $purchase->load([
            'supplier',
            'items.item',
            'voider',
            'creator',
        ]);

        $isBn = app()->getLocale() === 'bn';
        $canVoid = $request->user()->can('rows.void') && ! $purchase->isVoided();

        return Inertia::render('Purchases/Show', [
            'title' => __('admin.purchases.detail_title', ['no' => $purchase->purchase_no]),
            'purchase' => [
                'id' => $purchase->id,
                'purchase_no' => $purchase->purchase_no,
                'supplier_name' => $purchase->supplier?->name,
                'purchased_on' => $purchase->purchased_on?->format('d/m/Y'),
                'total' => $purchase->total,
                'paid_amount' => $purchase->paid_amount,
                'created_by_name' => $purchase->creator?->name,
                'notes' => $purchase->notes,
                'is_voided' => $purchase->isVoided(),
                'voided_at' => $purchase->voided_at?->format('d/m/Y H:i'),
                'voided_by_name' => $purchase->voider?->name,
                'void_reason' => $purchase->void_reason,
            ],
            'items' => $purchase->items->values()->map(function (PurchaseItem $line, int $index) use ($isBn): array {
                $item = $line->item;

                return [
                    'id' => $line->id,
                    'line' => $index + 1,
                    'item_name' => $item !== null
                        ? ($isBn ? $item->name_bn : $item->name_en)
                        : null,
                    'quantity' => $line->quantity,
                    'unit_label' => $item?->unit->label(),
                    'unit_price' => $line->unit_price,
                    'line_total' => $line->line_total,
                ];
            })->all(),
            'can' => [
                'void' => $canVoid,
            ],
            'urls' => [
                'index' => route('purchases.index'),
                'void' => route('purchases.void', $purchase),
            ],
            'labels' => [
                'summary' => __('admin.purchases.sections.summary'),
                'items' => __('admin.purchases.sections.items'),
                'supplier' => __('admin.purchases.fields.supplier'),
                'purchased_on' => __('admin.purchases.fields.purchased_on'),
                'total' => __('admin.purchases.fields.total'),
                'paid_amount' => __('admin.purchases.fields.paid_amount'),
                'created_by' => __('admin.purchases.fields.created_by'),
                'notes' => __('admin.purchases.fields.notes'),
                'voided' => __('admin.purchases.fields.voided'),
                'active' => __('admin.common.active'),
                'voided_at' => __('admin.purchases.fields.voided_at'),
                'voided_by' => __('admin.purchases.fields.voided_by'),
                'void_reason' => __('admin.purchases.fields.void_reason'),
                'line' => __('admin.purchases.fields.line'),
                'item' => __('admin.purchases.fields.item'),
                'quantity' => __('admin.purchases.fields.quantity'),
                'unit_price' => __('admin.purchases.fields.unit_price'),
                'line_total' => __('admin.purchases.fields.line_total'),
                'no_items' => __('admin.purchases.fields.no_items'),
                'void_action' => __('admin.purchases.fields.void_action'),
                'void_hint' => __('admin.purchases.fields.void_hint'),
                'back' => __('admin.common.back'),
                'cancel' => __('admin.common.cancel'),
            ],
        ]);
    }

    public function void(
        VoidPurchaseRequest $request,
        Purchase $purchase,
        VoidPurchase $action,
    ): RedirectResponse {
        $this->authorize('void', $purchase);

        $action->handle($purchase, $request->validated()['void_reason']);

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('status', __('admin.messages.purchase_voided'));
    }

    /**
     * @return array<int, string>
     */
    private function itemOptions(): array
    {
        $locale = app()->getLocale();

        return Item::query()
            ->orderBy('name_en')
            ->get(['id', 'name_bn', 'name_en', 'unit'])
            ->mapWithKeys(fn (Item $item): array => [
                $item->getKey() => ($locale === 'bn' ? $item->name_bn : $item->name_en)
                    .' ('.$item->unit->label().')',
            ])
            ->all();
    }
}
