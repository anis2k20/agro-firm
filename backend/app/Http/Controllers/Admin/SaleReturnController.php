<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sales\RecordReturn;
use App\Enums\RefundMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSaleReturnRequest;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function create(Request $request, Sale $sale): View|RedirectResponse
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
                    static fn (string $carry, $row): string => bcadd($carry, (string) $row->base_qty, 3),
                    '0.000',
                );
        }

        $returnableQty = [];

        foreach ($sale->items as $item) {
            $returnableQty[$item->getKey()] = bcsub((string) $item->base_qty, $returnedQty[$item->getKey()], 3);
        }

        return view('admin.sales.return', [
            'sale' => $sale,
            'returnableQty' => $returnableQty,
            'refundMethodOptions' => RefundMethod::options(),
            'today' => now()->toDateString(),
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
