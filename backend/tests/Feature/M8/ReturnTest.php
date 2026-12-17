<?php

namespace Tests\Feature\M8;

use App\Enums\BaseUnit;
use App\Enums\LivestockStatus;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItemAllocation;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\UnitEvent;
use App\Models\Voucher;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\UnitQuantityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ReturnTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_partial_return_splits_negative_allocations_proportionally_and_restocks_lots(): void
    {
        $owner = $this->userWithRole('owner');
        $unitA = LivestockUnit::factory()->create(['code' => 'A']);
        $unitB = LivestockUnit::factory()->create(['code' => 'B']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $lotA = $this->lot($egg, $unitA, '60', '2026-12-01');
        $lotB = $this->lot($egg, $unitB, '100', '2026-12-02');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '10.00')],
            [
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '1000.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();
        $this->assertSame('0.000', $lotA->fresh()->quantity_remaining);
        $this->assertSame('60.000', $lotB->fresh()->quantity_remaining);

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Broken eggs',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '50',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $return = SaleReturn::query()->firstOrFail();
        $this->assertSame('RET-202612-0001', $return->return_no);
        $this->assertSame($sale->id, $return->sale_id);
        $this->assertSame('2026-12-16', $return->returned_on?->toDateString());
        $this->assertSame('cash', $return->refund_method->value);
        $this->assertSame('500.00', $return->total);
        $this->assertSame($owner->id, $return->created_by);

        $returnItem = SaleReturnItem::query()->firstOrFail();
        $this->assertSame($return->id, $returnItem->sale_return_id);
        $this->assertSame($item->id, $returnItem->sale_item_id);
        $this->assertSame('50.000', $returnItem->base_qty);
        $this->assertSame('500.00', $returnItem->amount);
        $this->assertTrue($returnItem->restock);

        $allocations = SaleItemAllocation::query()
            ->where('sale_item_id', $item->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $allocations);
        $this->assertSame('60.000', $allocations[0]->quantity);
        $this->assertSame('600.00', $allocations[0]->revenue);
        $this->assertSame('40.000', $allocations[1]->quantity);
        $this->assertSame('400.00', $allocations[1]->revenue);

        $this->assertSame('-30.000', $allocations[2]->quantity);
        $this->assertSame($lotA->id, $allocations[2]->product_lot_id);
        $this->assertSame('-300.00', $allocations[2]->revenue);
        $this->assertSame('-20.000', $allocations[3]->quantity);
        $this->assertSame($lotB->id, $allocations[3]->product_lot_id);
        $this->assertSame('-200.00', $allocations[3]->revenue);

        $sumQty = '0.000';
        $sumRevenue = '0.00';

        foreach ($allocations as $allocation) {
            $sumQty = bcadd($sumQty, (string) $allocation->quantity, 3);
            $sumRevenue = bcadd($sumRevenue, (string) $allocation->revenue, 2);
        }

        $this->assertSame('50.000', $sumQty);
        $this->assertSame('500.00', $sumRevenue);
        $this->assertSame('30.000', $lotA->fresh()->quantity_remaining);
        $this->assertSame('80.000', $lotB->fresh()->quantity_remaining);
        $this->assertSame(0, CustomerLedger::query()->count());

        $this->assertDatabaseHas('activity_log', [
            'event' => 'sale_returns.created',
            'subject_type' => $return->getMorphClass(),
            'subject_id' => $return->id,
        ]);

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('RET-202612-0001')
            ->assertSee('500.00');
    }

    public function test_cash_return_for_a_customer_leaves_the_ledger_unchanged_and_can_skip_restock(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $lot = $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '500.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();
        $this->assertSame('50.000', $lot->fresh()->quantity_remaining);
        $this->assertSame(2, CustomerLedger::query()->where('customer_id', $customer->id)->count());

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Spoiled',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '10',
                'restock' => '0',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $return = SaleReturn::query()->firstOrFail();
        $this->assertSame('100.00', $return->total);
        $this->assertFalse($return->items()->firstOrFail()->restock);
        $this->assertSame('50.000', $lot->fresh()->quantity_remaining);
        $this->assertSame(2, CustomerLedger::query()->where('customer_id', $customer->id)->count());
        $this->assertSame('0.00', app(CustomerLedgerService::class)->currentDue($customer));

        $negative = SaleItemAllocation::query()
            ->where('sale_item_id', $item->id)
            ->where('quantity', '<', 0)
            ->firstOrFail();
        $this->assertSame('-10.000', $negative->quantity);
        $this->assertSame('-100.00', $negative->revenue);
    }

    public function test_voucher_refund_creates_a_return_sourced_voucher_linked_to_the_return(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '500.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();
        $ledgerEntries = CustomerLedger::query()->where('customer_id', $customer->id)->count();
        $this->assertSame(2, $ledgerEntries);

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Quality issue',
            'refund_method' => 'voucher',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '10',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $return = SaleReturn::query()->firstOrFail();
        $this->assertSame('100.00', $return->total);

        $voucher = Voucher::query()->firstOrFail();
        $this->assertSame('100.00', $voucher->amount);
        $this->assertSame($customer->id, $voucher->customer_id);
        $this->assertSame(VoucherSource::Return, $voucher->source);
        $this->assertSame($return->id, $voucher->sale_return_id);
        $this->assertSame('active', $voucher->status->value);
        $this->assertSame('2026-12-16', $voucher->issued_on?->toDateString());
        $this->assertSame('2027-03-16', $voucher->expires_on?->toDateString());
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $voucher->code);

        $this->assertSame($ledgerEntries, CustomerLedger::query()->where('customer_id', $customer->id)->count());
        $this->assertSame('0.00', app(CustomerLedgerService::class)->currentDue($customer));

        $this->assertDatabaseHas('activity_log', [
            'event' => 'vouchers.issued',
            'subject_type' => $voucher->getMorphClass(),
            'subject_id' => $voucher->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'sale_returns.created',
            'subject_type' => $return->getMorphClass(),
            'subject_id' => $return->id,
        ]);

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($voucher->code)
            ->assertSee($return->return_no);

        $this->actingAs($owner)->get(route('vouchers.show', $voucher))
            ->assertOk()
            ->assertSee($voucher->code)
            ->assertSee($return->return_no);
    }

    public function test_adjust_due_return_credits_the_ledger_and_rejects_return_above_due(): void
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
                'payments' => [$this->salePaymentPayload('cash', '400.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();
        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('600.00', $ledger->currentDue($customer));

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Partial return',
            'refund_method' => 'adjust_due',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '50',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame('100.00', $ledger->currentDue($customer));
        $this->assertSame('100.00', $ledger->saleOutstanding($sale->fresh()));
        $this->assertSame('50.000', $lot->fresh()->quantity_remaining);

        $entry = CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('return_adjustment', $entry->entry_type->value);
        $this->assertSame('500.00', $entry->credit);
        $this->assertSame('100.00', $entry->balance_after);

        $ledgerCount = CustomerLedger::query()->where('customer_id', $customer->id)->count();

        // 20 units = 200.00 exceeds the remaining 100.00 due on this invoice.
        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Too much return',
            'refund_method' => 'adjust_due',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '20',
                'restock' => '1',
            ]],
        ])->assertSessionHasErrors('refund_method');

        $this->assertSame(1, SaleReturn::query()->count());
        $this->assertSame($ledgerCount, CustomerLedger::query()->where('customer_id', $customer->id)->count());
        $this->assertSame('100.00', $ledger->currentDue($customer));
        $this->assertSame('50.000', $lot->fresh()->quantity_remaining);
    }

    public function test_direct_unit_return_restock_and_non_restock_adjust_sale_events(): void
    {
        $owner = $this->userWithRole('owner');
        $bird = $this->directProduct();
        $service = app(UnitQuantityService::class);

        // Restock: old sale event is voided and a reduced sale event is created.
        $unitA = LivestockUnit::factory()->create(['code' => 'CHK-A']);
        $this->stockUnit($unitA, '10.000');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '5', '500.00', ['livestock_unit_id' => $unitA->id])],
            [
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '2500.00')],
            ],
        ))->assertRedirect();

        $saleA = Sale::query()->with('items')->orderByDesc('id')->firstOrFail();
        $itemA = $saleA->items->first();
        $this->assertSame(LivestockStatus::PartiallySold, $unitA->fresh()->status);

        $this->actingAs($owner)->post(route('sales.returns.store', $saleA), [
            'returned_on' => '2026-12-16',
            'reason' => 'Return birds',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $itemA->id,
                'base_qty' => '2',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $saleA));

        $returnA = SaleReturn::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('1000.00', $returnA->total);
        $this->assertSame('7.000', $service->currentQuantity($unitA->fresh()));
        $this->assertSame(LivestockStatus::PartiallySold, $unitA->fresh()->status);

        $eventsA = UnitEvent::query()->where('sale_item_id', $itemA->id)->orderBy('id')->get();
        $this->assertSame(2, $eventsA->count());
        $this->assertNotNull($eventsA[0]->voided_at);
        $this->assertNull($eventsA[1]->voided_at);
        $this->assertSame('3.000', $eventsA[1]->quantity);
        $this->assertSame('Return RET-202612-0001', $eventsA[1]->notes);

        $allocationSumA = '0.00';

        foreach (SaleItemAllocation::query()->where('sale_item_id', $itemA->id)->get() as $allocation) {
            $allocationSumA = bcadd($allocationSumA, (string) $allocation->revenue, 2);
        }

        $this->assertSame('1500.00', $allocationSumA);

        // Non-restock: the active sale event stays untouched.
        $unitB = LivestockUnit::factory()->create(['code' => 'CHK-B']);
        $this->stockUnit($unitB, '10.000');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '4', '500.00', ['livestock_unit_id' => $unitB->id])],
            [
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '2000.00')],
            ],
        ))->assertRedirect();

        $saleB = Sale::query()->with('items')->orderByDesc('id')->firstOrFail();
        $itemB = $saleB->items->first();

        $this->actingAs($owner)->post(route('sales.returns.store', $saleB), [
            'returned_on' => '2026-12-16',
            'reason' => 'Return birds without restock',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $itemB->id,
                'base_qty' => '1',
                'restock' => '0',
            ]],
        ])->assertRedirect(route('sales.show', $saleB));

        $returnB = SaleReturn::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('RET-202612-0002', $returnB->return_no);
        $this->assertSame('500.00', $returnB->total);
        $this->assertSame('6.000', $service->currentQuantity($unitB->fresh()));

        $eventsB = UnitEvent::query()->where('sale_item_id', $itemB->id)->get();
        $this->assertCount(1, $eventsB);
        $this->assertNull($eventsB[0]->voided_at);
        $this->assertSame('4.000', $eventsB[0]->quantity);

        $allocationSumB = '0.00';

        foreach (SaleItemAllocation::query()->where('sale_item_id', $itemB->id)->get() as $allocation) {
            $allocationSumB = bcadd($allocationSumB, (string) $allocation->revenue, 2);
        }

        $this->assertSame('1500.00', $allocationSumB);
    }

    public function test_return_numbering_and_rejects_over_return_duplicate_unknown_and_empty_items(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('10000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '200', '2026-12-01');
        $this->lotProduct('Milk', ProductKind::Milk, BaseUnit::Liter, null, '20.00');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();

        // Another sale's item cannot be returned against this sale.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '5', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '50.00')],
            ],
        ))->assertRedirect();

        $otherSale = Sale::query()->orderByDesc('id')->firstOrFail();
        $otherItem = $otherSale->items()->firstOrFail();

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'First return',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '10',
                'restock' => '1',
            ]],
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Second return',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '5',
                'restock' => '1',
            ]],
        ])->assertRedirect();

        $this->assertSame(
            ['RET-202612-0001', 'RET-202612-0002'],
            SaleReturn::query()->orderBy('id')->pluck('return_no')->all(),
        );

        // 85 returnable, asking 90.
        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Too many',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '90',
                'restock' => '1',
            ]],
        ])->assertSessionHasErrors('items.0.base_qty');

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Duplicate line',
            'refund_method' => 'cash',
            'items' => [
                [
                    'sale_item_id' => $item->id,
                    'base_qty' => '1',
                    'restock' => '1',
                ],
                [
                    'sale_item_id' => $item->id,
                    'base_qty' => '1',
                    'restock' => '1',
                ],
            ],
        ])->assertSessionHasErrors('items.1.sale_item_id');

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Wrong item',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $otherItem->id,
                'base_qty' => '1',
                'restock' => '1',
            ]],
        ])->assertSessionHasErrors('items');

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'No items',
            'refund_method' => 'cash',
            'items' => [],
        ])->assertSessionHasErrors('items');

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Blank rows',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '',
                'restock' => '1',
            ]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(2, SaleReturn::query()->count());
    }

    public function test_return_rejects_cancelled_sales_and_walk_in_voucher_refunds(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '200', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '500.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $item = $sale->items->first();

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Cancelled sale',
        ])->assertRedirect();

        $this->actingAs($owner)->get(route('sales.returns.create', $sale))
            ->assertRedirect(route('sales.show', $sale))
            ->assertSessionHas('error');

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Return cancelled',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '1',
                'restock' => '1',
            ]],
        ])->assertSessionHasErrors('refund_method');

        // Walk-in sale: cash is allowed, voucher refund is rejected.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '20', '10.00')],
            [
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '200.00')],
            ],
        ))->assertRedirect();

        $walkIn = Sale::query()->orderByDesc('id')->firstOrFail();
        $walkInItem = $walkIn->items()->firstOrFail();

        $this->actingAs($owner)->post(route('sales.returns.store', $walkIn), [
            'returned_on' => '2026-12-16',
            'reason' => 'Voucher walk in',
            'refund_method' => 'voucher',
            'items' => [[
                'sale_item_id' => $walkInItem->id,
                'base_qty' => '1',
                'restock' => '1',
            ]],
        ])->assertSessionHasErrors('refund_method');

        $this->assertSame(0, SaleReturn::query()->count());

        $this->actingAs($owner)->postJson(route('sales.returns.store', $walkIn), [
            'returned_on' => 'not-a-date',
            'reason' => '',
            'refund_method' => 'bitcoin',
            'items' => [],
        ])->assertStatus(422);
    }
}
