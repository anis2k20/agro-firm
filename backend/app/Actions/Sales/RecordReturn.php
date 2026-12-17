<?php

namespace App\Actions\Sales;

use App\Enums\LedgerEntryType;
use App\Enums\RefundMethod;
use App\Enums\UnitEventType;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\ProductLot;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\UnitEvent;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\LotService;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\NumberGenerator;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Accounting\VoucherService;
use App\Support\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R16: partial return. Creates a RET number, negative allocation rows that
 * reduce unit revenue proportionally, optionally restocks lots/units, and
 * refunds by cash, adjust_due (ledger credit) or voucher (liability).
 */
final class RecordReturn
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly LotService $lots,
        private readonly CustomerLedgerService $ledger,
        private readonly VoucherService $vouchers,
        private readonly UnitQuantityService $quantities,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Sale $sale, array $data): SaleReturn
    {
        return DB::transaction(function () use ($sale, $data): SaleReturn {
            $lockedSale = Sale::query()
                ->whereKey($sale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->isCancelled()) {
                throw ValidationException::withMessages([
                    'refund_method' => __('admin.sales.errors.return_cancelled_sale'),
                ]);
            }

            $customer = $lockedSale->customer_id !== null
                ? Customer::query()->whereKey($lockedSale->customer_id)->lockForUpdate()->firstOrFail()
                : null;

            $refundMethod = RefundMethod::from((string) $data['refund_method']);

            if ($refundMethod !== RefundMethod::Cash && $customer === null) {
                throw ValidationException::withMessages([
                    'refund_method' => __('admin.sales.errors.refund_requires_customer'),
                ]);
            }

            $requested = [];

            foreach ((array) $data['items'] as $index => $row) {
                $saleItemId = (int) $row['sale_item_id'];

                if (isset($requested[$saleItemId])) {
                    throw ValidationException::withMessages([
                        'items.'.$index.'.sale_item_id' => __('admin.sales.errors.duplicate_return_item'),
                    ]);
                }

                $quantity = MoneyMath::round((string) $row['base_qty'], MoneyMath::QUANTITY_SCALE);

                if (bccomp($quantity, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
                    throw ValidationException::withMessages([
                        'items.'.$index.'.base_qty' => __('admin.sales.errors.quantity_required'),
                    ]);
                }

                $requested[$saleItemId] = [
                    'quantity' => $quantity,
                    'restock' => (bool) ($row['restock'] ?? true),
                    'index' => $index,
                ];
            }

            if ($requested === []) {
                throw ValidationException::withMessages([
                    'items' => __('admin.sales.errors.return_items_required'),
                ]);
            }

            $itemIds = array_keys($requested);
            $items = SaleItem::query()
                ->where('sale_id', $lockedSale->getKey())
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== count($itemIds)) {
                throw ValidationException::withMessages([
                    'items' => __('admin.sales.errors.return_item_not_in_sale'),
                ]);
            }

            $returnedRows = SaleReturnItem::query()
                ->whereIn('sale_item_id', $itemIds)
                ->get(['sale_item_id', 'base_qty']);
            $returnedByItem = [];

            foreach ($returnedRows as $returnedRow) {
                $id = (int) $returnedRow->sale_item_id;
                $returnedByItem[$id] = MoneyMath::add(
                    $returnedByItem[$id] ?? '0.000',
                    (string) $returnedRow->base_qty,
                    MoneyMath::QUANTITY_SCALE,
                );
            }

            $prepared = [];
            $total = '0.00';

            foreach ($requested as $itemId => $request) {
                /** @var SaleItem $item */
                $item = $items->get($itemId);
                $alreadyReturned = $returnedByItem[$itemId] ?? '0.000';
                $returnable = MoneyMath::sub((string) $item->base_qty, $alreadyReturned, MoneyMath::QUANTITY_SCALE);

                if (bccomp($request['quantity'], $returnable, MoneyMath::QUANTITY_SCALE) > 0) {
                    $locale = app()->getLocale();
                    $productName = $item->product
                        ? ($locale === 'bn' ? $item->product->name_bn : $item->product->name_en)
                        : (string) $item->product_id;

                    throw ValidationException::withMessages([
                        'items.'.$request['index'].'.base_qty' => __('admin.sales.errors.return_qty_exceeded', [
                            'product' => $productName,
                            'available' => $returnable,
                            'requested' => $request['quantity'],
                        ]),
                    ]);
                }

                $amount = bccomp((string) $item->base_qty, '0', MoneyMath::QUANTITY_SCALE) === 0
                    ? '0.00'
                    : MoneyMath::money(MoneyMath::div(
                        MoneyMath::mul((string) $item->net_total, $request['quantity'], 8),
                        (string) $item->base_qty,
                        8,
                    ));

                $total = MoneyMath::add($total, $amount, MoneyMath::MONEY_SCALE);

                $prepared[] = [
                    'item' => $item,
                    'quantity' => $request['quantity'],
                    'restock' => $request['restock'],
                    'amount' => $amount,
                ];
            }

            if ($refundMethod === RefundMethod::AdjustDue) {
                $outstanding = $this->ledger->saleOutstanding($lockedSale);

                if (bccomp($total, $outstanding, MoneyMath::MONEY_SCALE) > 0) {
                    throw ValidationException::withMessages([
                        'refund_method' => __('admin.sales.errors.return_above_due', [
                            'total' => $total,
                            'due' => $outstanding,
                        ]),
                    ]);
                }
            }

            if ($refundMethod === RefundMethod::Voucher && bccomp($total, '0', MoneyMath::MONEY_SCALE) <= 0) {
                throw ValidationException::withMessages([
                    'refund_method' => __('admin.sales.errors.voucher_refund_zero'),
                ]);
            }

            $preparedItemIds = array_map(static fn (array $row): int => (int) $row['item']->getKey(), $prepared);

            $allocations = SaleItemAllocation::query()
                ->whereIn('sale_item_id', $preparedItemIds)
                ->where('quantity', '>', 0)
                ->orderBy('id')
                ->get()
                ->groupBy('sale_item_id');

            $lotIds = $allocations->flatten(1)->pluck('product_lot_id')->filter()->unique()->sort()->values()->all();
            $lots = ProductLot::query()
                ->whereIn('id', $lotIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $unitIds = $allocations->flatten(1)->pluck('livestock_unit_id')
                ->merge($items->pluck('livestock_unit_id')->filter())
                ->unique()
                ->sort()
                ->values()
                ->all();

            $units = LivestockUnit::query()
                ->whereIn('id', $unitIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $returnedOn = (string) $data['returned_on'];

            $saleReturn = SaleReturn::create([
                'return_no' => $this->numbers->next('RET', $returnedOn),
                'sale_id' => $lockedSale->getKey(),
                'returned_on' => $returnedOn,
                'reason' => (string) $data['reason'],
                'refund_method' => $refundMethod->value,
                'total' => $total,
                'created_by' => auth()->id(),
            ]);

            foreach ($prepared as $row) {
                /** @var SaleItem $item */
                $item = $row['item'];

                SaleReturnItem::create([
                    'sale_return_id' => $saleReturn->getKey(),
                    'sale_item_id' => $item->getKey(),
                    'base_qty' => $row['quantity'],
                    'amount' => $row['amount'],
                    'restock' => $row['restock'],
                    'created_by' => auth()->id(),
                ]);

                /** @var Collection<int, SaleItemAllocation> $itemAllocations */
                $itemAllocations = $allocations->get($item->getKey()) ?? collect();

                $this->createNegativeAllocations(
                    $item,
                    $row['quantity'],
                    $row['amount'],
                    $row['restock'],
                    $itemAllocations,
                    $lots,
                );

                if ($row['restock'] && $item->livestock_unit_id !== null) {
                    $this->restockDirectUnit(
                        $lockedSale,
                        $item,
                        (int) $item->livestock_unit_id,
                        $row['quantity'],
                        $saleReturn->return_no,
                        $units->get((int) $item->livestock_unit_id),
                    );
                }
            }

            if ($refundMethod === RefundMethod::AdjustDue && $customer !== null) {
                $this->ledger->credit(
                    $customer,
                    LedgerEntryType::ReturnAdjustment,
                    $returnedOn,
                    $total,
                    $saleReturn,
                    __('admin.sales.ledger_return_note', [
                        'no' => $saleReturn->return_no,
                        'invoice' => $lockedSale->invoice_no,
                    ]),
                );
            } elseif ($refundMethod === RefundMethod::Voucher && $customer !== null) {
                $voucher = $this->vouchers->issue(
                    $customer,
                    $total,
                    $returnedOn,
                    VoucherSource::Return,
                    $saleReturn,
                    __('admin.vouchers.return_note', ['no' => $saleReturn->return_no]),
                );

                AuditLogger::log(
                    'vouchers.issued',
                    $voucher,
                    [],
                    array_intersect_key($voucher->getAttributes(), array_flip($voucher->getFillable())),
                );
            }

            AuditLogger::log(
                'sale_returns.created',
                $saleReturn,
                [],
                array_intersect_key($saleReturn->getAttributes(), array_flip($saleReturn->getFillable())),
            );

            return $saleReturn->load(['items.saleItem.product', 'sale', 'voucher']);
        });
    }

    /**
     * @param  Collection<int, SaleItemAllocation>  $allocations
     * @param  Collection<int, ProductLot>  $lots
     */
    private function createNegativeAllocations(
        SaleItem $item,
        string $quantity,
        string $amount,
        bool $restock,
        Collection $allocations,
        Collection $lots,
    ): void {
        $baseQty = (string) $item->base_qty;
        $netTotal = (string) $item->net_total;
        $count = $allocations->count();

        if ($count === 0 || bccomp($baseQty, '0', MoneyMath::QUANTITY_SCALE) === 0) {
            return;
        }

        $quantityUsed = '0.000';
        $revenueUsed = '0.00';
        $index = 0;

        foreach ($allocations as $allocation) {
            $index++;
            $isLast = $index === $count;

            if ($isLast) {
                $shareQty = MoneyMath::sub($quantity, $quantityUsed, MoneyMath::QUANTITY_SCALE);
                $shareRevenue = MoneyMath::sub($amount, $revenueUsed, MoneyMath::MONEY_SCALE);
            } else {
                $shareQty = bcadd(
                    MoneyMath::div(
                        MoneyMath::mul($quantity, (string) $allocation->quantity, 8),
                        $baseQty,
                        8,
                    ),
                    '0',
                    MoneyMath::QUANTITY_SCALE,
                );

                $shareRevenue = bccomp($netTotal, '0', MoneyMath::MONEY_SCALE) === 0
                    ? '0.00'
                    : bcadd(
                        MoneyMath::div(
                            MoneyMath::mul($amount, (string) $allocation->revenue, 8),
                            $netTotal,
                            8,
                        ),
                        '0',
                        MoneyMath::MONEY_SCALE,
                    );
            }

            if (bccomp($shareQty, '0', MoneyMath::QUANTITY_SCALE) === 0
                && bccomp($shareRevenue, '0', MoneyMath::MONEY_SCALE) === 0) {
                continue;
            }

            SaleItemAllocation::create([
                'sale_item_id' => $item->getKey(),
                'livestock_unit_id' => $allocation->livestock_unit_id,
                'product_lot_id' => $allocation->product_lot_id,
                'quantity' => $this->negate($shareQty, MoneyMath::QUANTITY_SCALE),
                'revenue' => $this->negate($shareRevenue, MoneyMath::MONEY_SCALE),
            ]);

            if ($restock && $allocation->product_lot_id !== null) {
                /** @var ProductLot|null $lot */
                $lot = $lots->get($allocation->product_lot_id);

                if ($lot !== null) {
                    $this->lots->restore($lot, $shareQty);
                }
            }

            $quantityUsed = MoneyMath::add($quantityUsed, $shareQty, MoneyMath::QUANTITY_SCALE);
            $revenueUsed = MoneyMath::add($revenueUsed, $shareRevenue, MoneyMath::MONEY_SCALE);
        }
    }

    private function restockDirectUnit(
        Sale $sale,
        SaleItem $item,
        int $unitId,
        string $quantity,
        string $returnNo,
        ?LivestockUnit $unit,
    ): void {
        $events = UnitEvent::query()
            ->where('sale_item_id', $item->getKey())
            ->whereNull('voided_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($events->isEmpty()) {
            return;
        }

        $activeQuantity = '0.000';

        foreach ($events as $event) {
            $activeQuantity = MoneyMath::add($activeQuantity, (string) $event->quantity, MoneyMath::QUANTITY_SCALE);
        }

        $newQuantity = MoneyMath::sub($activeQuantity, $quantity, MoneyMath::QUANTITY_SCALE);

        if (bccomp($newQuantity, '0', MoneyMath::QUANTITY_SCALE) < 0) {
            $newQuantity = '0.000';
        }

        $now = now();
        $occurredOn = $sale->sold_on?->toDateString() ?? now()->toDateString();

        foreach ($events as $event) {
            $oldValues = array_intersect_key($event->getAttributes(), array_flip($event->getFillable()));
            $event->voided_at = $now;
            $event->void_reason = 'Return '.$returnNo;
            $event->voided_by = auth()->id();
            $event->save();

            AuditLogger::log('unit_events.voided', $event, $oldValues, array_intersect_key($event->getAttributes(), array_flip($event->getFillable())));
        }

        if (bccomp($newQuantity, '0', MoneyMath::QUANTITY_SCALE) > 0) {
            $event = UnitEvent::create([
                'livestock_unit_id' => $unitId,
                'type' => UnitEventType::Sale->value,
                'occurred_on' => $occurredOn,
                'quantity' => $newQuantity,
                'amount' => '0.00',
                'transport_cost' => '0.00',
                'sale_item_id' => $item->getKey(),
                'notes' => __('admin.sales.return_unit_note', ['no' => $returnNo]),
                'created_by' => auth()->id(),
            ]);

            AuditLogger::log('unit_events.created', $event, [], array_intersect_key($event->getAttributes(), array_flip($event->getFillable())));
        }

        $unit ??= LivestockUnit::query()->whereKey($unitId)->lockForUpdate()->first();

        if ($unit !== null) {
            $oldStatus = $unit->status->value;
            $newStatus = $this->quantities->syncStatus($unit);

            if ($oldStatus !== $newStatus->value) {
                AuditLogger::log(
                    'livestock_units.status_changed',
                    $unit,
                    ['status' => $oldStatus],
                    ['status' => $newStatus->value],
                );
            }
        }
    }

    private function negate(string $value, int $scale): string
    {
        if (bccomp($value, '0', $scale) === 0) {
            return bcadd('0', '0', $scale);
        }

        return '-'.ltrim($value, '-');
    }
}
