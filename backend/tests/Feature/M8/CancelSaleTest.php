<?php

namespace Tests\Feature\M8;

use App\Enums\BaseUnit;
use App\Enums\LivestockStatus;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItemAllocation;
use App\Models\UnitEvent;
use App\Models\VoucherRedemption;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Accounting\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class CancelSaleTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_cancel_restores_lots_reverses_allocations_payments_and_ledger(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create();
        $unitA = LivestockUnit::factory()->create(['code' => 'A']);
        $unitB = LivestockUnit::factory()->create(['code' => 'B']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '12.00');
        $lotA = $this->lot($egg, $unitA, '120', '2026-12-01');
        $lotB = $this->lot($egg, $unitB, '120', '2026-12-02');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '150', '12.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '800.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();
        $this->assertSame('0.000', $lotA->fresh()->quantity_remaining);
        $this->assertSame('90.000', $lotB->fresh()->quantity_remaining);

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Customer returned entire order',
        ])->assertRedirect(route('sales.show', $sale));

        $fresh = $sale->fresh();
        $this->assertTrue($fresh->isCancelled());
        $this->assertNotNull($fresh->cancelled_at);
        $this->assertSame('Customer returned entire order', $fresh->cancel_reason);

        $this->assertSame('120.000', $lotA->fresh()->quantity_remaining);
        $this->assertSame('120.000', $lotB->fresh()->quantity_remaining);

        $allocations = SaleItemAllocation::query()
            ->where('sale_item_id', $item->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $allocations);

        $this->assertSame('120.000', $allocations[0]->quantity);
        $this->assertSame('1440.00', $allocations[0]->revenue);
        $this->assertSame('30.000', $allocations[1]->quantity);
        $this->assertSame('360.00', $allocations[1]->revenue);

        $this->assertSame('-120.000', $allocations[2]->quantity);
        $this->assertSame($lotA->id, $allocations[2]->product_lot_id);
        $this->assertSame('-1440.00', $allocations[2]->revenue);
        $this->assertSame('-30.000', $allocations[3]->quantity);
        $this->assertSame($lotB->id, $allocations[3]->product_lot_id);
        $this->assertSame('-360.00', $allocations[3]->revenue);

        $sumQty = '0.000';
        $sumRevenue = '0.00';

        foreach ($allocations as $allocation) {
            $sumQty = bcadd($sumQty, (string) $allocation->quantity, 3);
            $sumRevenue = bcadd($sumRevenue, (string) $allocation->revenue, 2);
        }

        $this->assertSame('0.000', $sumQty);
        $this->assertSame('0.00', $sumRevenue);

        $payment = Payment::query()->firstOrFail();
        $this->assertNotNull($payment->reversed_at);

        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('0.00', $ledger->currentDue($customer));

        $lastEntry = CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('cancellation', $lastEntry->entry_type->value);
        $this->assertSame('0.00', $lastEntry->debit);
        $this->assertSame('1000.00', $lastEntry->credit);
        $this->assertSame('0.00', $lastEntry->balance_after);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'sales.cancelled',
            'subject_type' => $sale->getMorphClass(),
            'subject_id' => $sale->id,
        ]);

        // A second cancel is rejected and writes nothing.
        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Cancel again',
        ])->assertSessionHasErrors('cancel_reason');

        $this->assertSame(4, SaleItemAllocation::query()->where('sale_item_id', $item->id)->count());
        $this->assertSame(3, CustomerLedger::query()->where('customer_id', $customer->id)->count());
        $this->assertSame('0.00', $ledger->currentDue($customer));
    }

    public function test_cancel_reverses_voucher_redemptions_and_restores_the_voucher_balance(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '200', '2026-12-01');
        $voucher = app(VoucherService::class)->issue($customer, '500.00', '2026-12-15', VoucherSource::Manual);

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '80', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [
                    [
                        'method' => 'voucher',
                        'amount' => '500.00',
                        'voucher_code' => $voucher->code,
                    ],
                    $this->salePaymentPayload('cash', '300.00'),
                ],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $voucherService = app(VoucherService::class);
        $this->assertSame('0.00', $voucherService->balance($voucher->fresh()));

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Entered by mistake',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertTrue($sale->fresh()->isCancelled());
        $this->assertSame('500.00', $voucherService->balance($voucher->fresh()));
        $this->assertSame(1, VoucherRedemption::query()->count());

        $redemption = VoucherRedemption::query()->firstOrFail();
        $this->assertNotNull($redemption->reversed_at);

        $this->assertSame(2, Payment::query()->count());
        $this->assertSame(2, Payment::query()->whereNotNull('reversed_at')->count());

        $this->assertSame('0.00', app(CustomerLedgerService::class)->currentDue($customer));

        $lastEntry = CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('cancellation', $lastEntry->entry_type->value);
        $this->assertSame('0.00', $lastEntry->credit);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'vouchers.redemption_reversed',
            'subject_type' => $voucher->getMorphClass(),
            'subject_id' => $voucher->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'sales.cancelled',
            'subject_type' => $sale->getMorphClass(),
            'subject_id' => $sale->id,
        ]);
    }

    public function test_cancel_after_adjust_due_return_credits_only_the_remaining_outstanding(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $lot = $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Spoiled eggs',
            'refund_method' => 'adjust_due',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '20',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('800.00', $ledger->currentDue($customer));
        $this->assertSame('800.00', $ledger->saleOutstanding($sale->fresh()));
        $this->assertSame('20.000', $lot->fresh()->quantity_remaining);

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Customer cancelled the rest',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame('0.00', $ledger->currentDue($customer));
        $this->assertSame('100.000', $lot->fresh()->quantity_remaining);

        $lastEntry = CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('cancellation', $lastEntry->entry_type->value);
        $this->assertSame('800.00', $lastEntry->credit);

        $allocations = SaleItemAllocation::query()
            ->where('sale_item_id', $item->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $allocations);
        $this->assertSame('100.000', $allocations[0]->quantity);
        $this->assertSame('-20.000', $allocations[1]->quantity);
        $this->assertSame('-80.000', $allocations[2]->quantity);

        $sumQty = '0.000';

        foreach ($allocations as $allocation) {
            $sumQty = bcadd($sumQty, (string) $allocation->quantity, 3);
        }

        $this->assertSame('0.000', $sumQty);
    }

    public function test_cancel_direct_unit_sale_voids_the_sale_event_and_restores_status(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'CHK-010']);
        $bird = $this->directProduct();
        $this->stockUnit($unit, '10.000');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '3', '500.00', [
                'livestock_unit_id' => $unit->id,
            ])],
            [
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '1500.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();
        $this->assertSame(LivestockStatus::PartiallySold, $unit->fresh()->status);

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Wrong sale',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertTrue($sale->fresh()->isCancelled());
        $this->assertSame(0, UnitEvent::query()->where('sale_item_id', $item->id)->whereNull('voided_at')->count());
        $this->assertSame(1, UnitEvent::query()->where('sale_item_id', $item->id)->whereNotNull('voided_at')->count());
        $this->assertSame(LivestockStatus::Running, $unit->fresh()->status);
        $this->assertSame('10.000', app(UnitQuantityService::class)->currentQuantity($unit->fresh()));

        $allocations = SaleItemAllocation::query()
            ->where('sale_item_id', $item->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $allocations);
        $this->assertSame('-3.000', $allocations[1]->quantity);
        $this->assertSame('-1500.00', $allocations[1]->revenue);
    }
}
