<?php

namespace App\Actions\Sales;

use App\Enums\LedgerEntryType;
use App\Enums\SaleStatus;
use App\Enums\UnitEventType;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\ProductLot;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\UnitEvent;
use App\Models\VoucherRedemption;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\LotService;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\UnitQuantityService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R16: cancels a whole invoice. Reverses lots, unit quantities, revenue
 * allocations, payments and voucher redemptions, and restores the customer
 * ledger balance to where it stood before the sale.
 */
final class CancelSale
{
    public function __construct(
        private readonly CustomerLedgerService $ledger,
        private readonly LotService $lots,
        private readonly UnitQuantityService $quantities,
    ) {}

    public function handle(Sale $sale, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $reason): Sale {
            $locked = Sale::query()
                ->whereKey($sale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages([
                    'cancel_reason' => __('admin.sales.errors.already_cancelled'),
                ]);
            }

            $customer = $locked->customer_id !== null
                ? Customer::query()->whereKey($locked->customer_id)->lockForUpdate()->firstOrFail()
                : null;

            $oldValues = $this->auditPayload($locked);

            $items = SaleItem::query()
                ->where('sale_id', $locked->getKey())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $itemIds = $items->pluck('id')->all();

            $allocations = SaleItemAllocation::query()
                ->whereIn('sale_item_id', $itemIds)
                ->orderBy('id')
                ->get();

            $lotIds = $allocations->pluck('product_lot_id')->filter()->unique()->sort()->values()->all();
            $lots = ProductLot::query()
                ->whereIn('id', $lotIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $unitIds = $items->pluck('livestock_unit_id')->filter()
                ->merge($allocations->pluck('livestock_unit_id'))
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

            $reversedAllocations = 0;
            $restoredQuantity = '0.000';

            foreach ($items as $item) {
                $itemAllocations = $allocations->where('sale_item_id', $item->getKey());
                $net = [];

                foreach ($itemAllocations as $alloc) {
                    $key = ($alloc->product_lot_id ?? 'u').':'.$alloc->livestock_unit_id;

                    if (! isset($net[$key])) {
                        $net[$key] = [
                            'product_lot_id' => $alloc->product_lot_id,
                            'livestock_unit_id' => (int) $alloc->livestock_unit_id,
                            'quantity' => '0.000',
                            'revenue' => '0.00',
                        ];
                    }

                    $net[$key]['quantity'] = MoneyMath::add($net[$key]['quantity'], (string) $alloc->quantity, MoneyMath::QUANTITY_SCALE);
                    $net[$key]['revenue'] = MoneyMath::add($net[$key]['revenue'], (string) $alloc->revenue, MoneyMath::MONEY_SCALE);
                }

                $directRemaining = '0.000';

                foreach ($net as $bucket) {
                    $quantity = $bucket['quantity'];
                    $revenue = $bucket['revenue'];

                    if (bccomp($quantity, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
                        continue;
                    }

                    SaleItemAllocation::create([
                        'sale_item_id' => $item->getKey(),
                        'livestock_unit_id' => $bucket['livestock_unit_id'],
                        'product_lot_id' => $bucket['product_lot_id'],
                        'quantity' => $this->negate($quantity, MoneyMath::QUANTITY_SCALE),
                        'revenue' => $this->negate($revenue, MoneyMath::MONEY_SCALE),
                    ]);

                    $reversedAllocations++;
                    $restoredQuantity = MoneyMath::add($restoredQuantity, $quantity, MoneyMath::QUANTITY_SCALE);

                    if ($bucket['product_lot_id'] !== null) {
                        /** @var ProductLot|null $lot */
                        $lot = $lots->get($bucket['product_lot_id']);

                        if ($lot !== null) {
                            $this->lots->restore($lot, $quantity);
                        }
                    } else {
                        $directRemaining = MoneyMath::add($directRemaining, $quantity, MoneyMath::QUANTITY_SCALE);
                    }
                }

                if ($item->livestock_unit_id !== null) {
                    $this->reverseDirectUnitEvents(
                        $item,
                        (int) $item->livestock_unit_id,
                        $directRemaining,
                        $reason,
                        $units->get((int) $item->livestock_unit_id),
                    );
                }
            }

            $cancellationCredit = '0.00';

            if ($customer !== null) {
                $cancellationCredit = $this->ledger->saleOutstanding($locked);

                $this->ledger->credit(
                    $customer,
                    LedgerEntryType::Cancellation,
                    now()->toDateString(),
                    $cancellationCredit,
                    $locked,
                    __('admin.sales.ledger_cancel_note', ['no' => $locked->invoice_no]),
                );
            }

            $now = now();
            $reversedPayments = [];

            $payments = Payment::query()
                ->where('sale_id', $locked->getKey())
                ->whereNull('reversed_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($payments as $payment) {
                $payment->reversed_at = $now;
                $payment->save();
                $reversedPayments[] = $payment->getKey();
            }

            $redemptions = VoucherRedemption::query()
                ->where('sale_id', $locked->getKey())
                ->whereNull('reversed_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($redemptions as $redemption) {
                $redemption->reversed_at = $now;
                $redemption->save();

                AuditLogger::log(
                    'vouchers.redemption_reversed',
                    $redemption->voucher,
                    ['reversed_at' => null],
                    [
                        'redemption_id' => $redemption->getKey(),
                        'voucher_code' => $redemption->voucher?->code,
                        'sale_id' => $locked->getKey(),
                        'amount' => (string) $redemption->amount,
                        'reversed_at' => $now->toDateTimeString(),
                    ],
                );
            }

            $locked->status = SaleStatus::Cancelled;
            $locked->cancelled_at = $now;
            $locked->cancel_reason = $reason;
            $locked->save();

            AuditLogger::log(
                'sales.cancelled',
                $locked,
                $oldValues,
                array_merge($this->auditPayload($locked), [
                    'reason' => $reason,
                    'reversed_payments' => $reversedPayments,
                    'reversed_redemptions' => $redemptions->pluck('id')->all(),
                    'reversed_allocations' => $reversedAllocations,
                    'restored_quantity' => $restoredQuantity,
                    'cancellation_credit' => $cancellationCredit,
                ]),
            );

            return $locked;
        });
    }

    private function reverseDirectUnitEvents(
        SaleItem $item,
        int $unitId,
        string $netRemaining,
        string $reason,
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

        $now = now();
        $occurredOn = $events->first()->occurred_on?->toDateString() ?? now()->toDateString();

        foreach ($events as $event) {
            $oldValues = $this->auditPayload($event);
            $event->voided_at = $now;
            $event->void_reason = 'Sale cancelled: '.$reason;
            $event->voided_by = auth()->id();
            $event->save();

            AuditLogger::log('unit_events.voided', $event, $oldValues, $this->auditPayload($event));
        }

        $residual = MoneyMath::sub($activeQuantity, $netRemaining, MoneyMath::QUANTITY_SCALE);

        if (bccomp($residual, '0', MoneyMath::QUANTITY_SCALE) > 0) {
            $event = UnitEvent::create([
                'livestock_unit_id' => $unitId,
                'type' => UnitEventType::Sale->value,
                'occurred_on' => $occurredOn,
                'quantity' => $residual,
                'amount' => '0.00',
                'transport_cost' => '0.00',
                'sale_item_id' => $item->getKey(),
                'notes' => __('admin.sales.cancel_unit_note', ['no' => $reason]),
                'created_by' => auth()->id(),
            ]);

            AuditLogger::log('unit_events.created', $event, [], $this->auditPayload($event));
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

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
