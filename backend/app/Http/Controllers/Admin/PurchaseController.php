<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Stock\RecordPurchase;
use App\Actions\Stock\VoidPurchase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePurchaseRequest;
use App\Http\Requests\Admin\VoidPurchaseRequest;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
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

        return view('admin.purchases.index', [
            'purchases' => $purchases,
            'search' => $search,
            'canCreate' => $request->user()->can('purchases.manage'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Purchase::class);

        return view('admin.purchases.create', [
            'supplierOptions' => Supplier::query()->orderBy('name')->pluck('name', 'id')->all(),
            'itemOptions' => $this->itemOptions(),
            'today' => now()->toDateString(),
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

    public function show(Purchase $purchase, Request $request): View
    {
        $this->authorize('view', $purchase);

        $purchase->load([
            'supplier',
            'items.item',
            'voider',
            'creator',
        ]);

        return view('admin.purchases.show', [
            'purchase' => $purchase,
            'canVoid' => $request->user()->can('rows.void') && ! $purchase->isVoided(),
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
