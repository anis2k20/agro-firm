<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sales\RecordReturn;
use App\Enums\RefundMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSaleReturnRequest;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SaleReturnController extends Controller
{
    public function create(Request $request, Sale $sale): InertiaResponse|RedirectResponse
    {
        $this->authorize('createReturn', $sale);

        if ($sale->isCancelled()) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('error', __('admin.sales.errors.return_cancelled_sale'));
        }

        $sale->load(['customer', 'items.product', 'items.returnItems']);

        $returnedQty = [];

        foreach ($sale->items as $item) {
            $returnedQty[$item->getKey()] = $item->returnItems->isEmpty()
                ? '0.000'
                : $item->returnItems->reduce(
                    static fn (string $carry, object $row): string => bcadd($carry, (string) $row->base_qty, 3),
                    '0.000',
                );
        }

        $locale = app()->getLocale();
        $items = [];

        foreach ($sale->items as $item) {
            $returnable = bcsub((string) $item->base_qty, $returnedQty[$item->getKey()], 3);
            $items[] = [
                'id' => $item->getKey(),
                'product_name' => $item->product
                    ? ($locale === 'bn' ? $item->product->name_bn : $item->product->name_en)
                    : '—',
                'base_qty' => $item->base_qty,
                'base_unit_label' => $item->product?->base_unit?->label(),
                'returnable_qty' => $returnable,
            ];
        }

        return Inertia::render('Sales/Return', [
            'title' => __('admin.sales.return_title', ['no' => $sale->invoice_no]),
            'sale' => [
                'id' => $sale->getKey(),
                'invoice_no' => $sale->invoice_no,
                'sold_on' => $sale->sold_on?->format('d/m/Y'),
                'customer_name' => $sale->customer?->name,
            ],
            'items' => $items,
            'options' => [
                'refund_methods' => RefundMethod::options(),
            ],
            'today' => now()->toDateString(),
            'urls' => [
                'store' => route('sales.returns.store', $sale),
                'show' => route('sales.show', $sale),
            ],
            'labels' => [
                'back' => __('admin.common.back'),
                'cancel' => __('admin.common.cancel'),
                'header' => __('admin.sales.sections.header'),
                'items' => __('admin.sales.sections.items'),
                'returned_on' => __('admin.sales.fields.returned_on'),
                'refund_method' => __('admin.sales.fields.refund_method'),
                'reason' => __('admin.sales.fields.reason'),
                'product' => __('admin.sales.fields.product'),
                'quantity' => __('admin.sales.fields.quantity'),
                'returnable_qty' => __('admin.sales.fields.returnable_qty'),
                'return_qty' => __('admin.sales.fields.return_qty'),
                'restock' => __('admin.sales.fields.restock'),
                'return_record' => __('admin.sales.return_record'),
                'walk_in' => __('admin.sales.walk_in'),
            ],
        ]);
    }

    public function store(StoreSaleReturnRequest $request, Sale $sale, RecordReturn $action): RedirectResponse
    {
        $this->authorize('createReturn', $sale);

        $saleReturn = $action->handle($sale, $request->validated());

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', __('admin.messages.return_recorded', ['no' => $saleReturn->return_no]));
    }
}
