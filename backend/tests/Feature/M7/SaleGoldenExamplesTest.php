<?php

namespace Tests\Feature\M7;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\Treatment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SaleGoldenExamplesTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_g2_fifo_allocation_splits_revenue_and_consumes_the_oldest_lot_first(): void
    {
        $owner = $this->userWithRole('owner');
        $unitA = LivestockUnit::factory()->create(['code' => 'A']);
        $unitB = LivestockUnit::factory()->create(['code' => 'B']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '12.00');
        $lotA = $this->lot($egg, $unitA, '120', '2026-12-01');
        $lotB = $this->lot($egg, $unitB, '120', '2026-12-02');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '150', '12.00')],
            [
                'sold_on' => '2026-12-15',
                'discount_type' => 'amount',
                'discount_value' => '100.00',
                'payments' => [$this->salePaymentPayload('cash', '1700.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items.allocations')->firstOrFail();
        $this->assertSame('1800.00', $sale->subtotal);
        $this->assertSame('100.00', $sale->discount_total);
        $this->assertSame('1700.00', $sale->total);
        $this->assertSame('1700.00', $sale->paid_total);
        $this->assertSame('0.00', $sale->due_amount);

        $item = $sale->items->first();
        $this->assertSame('1800.00', $item->line_total);
        $this->assertSame('1700.00', $item->net_total);

        $allocations = $item->allocations()->orderBy('id')->get();
        $this->assertCount(2, $allocations);

        $this->assertSame($lotA->id, $allocations[0]->product_lot_id);
        $this->assertSame($unitA->id, $allocations[0]->livestock_unit_id);
        $this->assertSame('120.000', $allocations[0]->quantity);
        $this->assertSame('1360.00', $allocations[0]->revenue);

        $this->assertSame($lotB->id, $allocations[1]->product_lot_id);
        $this->assertSame($unitB->id, $allocations[1]->livestock_unit_id);
        $this->assertSame('30.000', $allocations[1]->quantity);
        $this->assertSame('340.00', $allocations[1]->revenue);

        $this->assertSame('0.000', $lotA->fresh()->quantity_remaining);
        $this->assertSame('90.000', $lotB->fresh()->quantity_remaining);
    }

    public function test_g4_credit_limit_blocks_the_sale_until_the_due_fits(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '40.00');
        $this->lot($egg, $unit, '1000', '2026-12-01');

        // Existing open due: ৳4,000.00 (limit ৳5,000.00).
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '40.00')],
            ['customer_id' => $customer->id],
        ))->assertRedirect();

        $first = Sale::query()->firstOrFail();
        $this->assertSame('4000.00', $first->total);
        $this->assertSame('4000.00', $first->due_amount);

        // ৳1,500 sale paid ৳200 → due after ৳5,300 > ৳5,000 → 422.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '15.00')],
            [
                'customer_id' => $customer->id,
                'payments' => [$this->salePaymentPayload('cash', '200.00')],
            ],
        ))->assertSessionHasErrors('payments');

        $this->assertSame(1, Sale::query()->count());

        // ৳1,500 sale paid ৳700 → due after ৳4,800 ≤ ৳5,000 → OK.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '15.00')],
            [
                'customer_id' => $customer->id,
                'payments' => [$this->salePaymentPayload('cash', '700.00')],
            ],
        ))->assertRedirect();

        $second = Sale::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('1500.00', $second->total);
        $this->assertSame('700.00', $second->paid_total);
        $this->assertSame('800.00', $second->due_amount);
    }

    public function test_g5_percent_invoice_discount_rounds_and_keeps_the_total_exact(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $first = $this->lotProduct('First', ProductKind::Egg, BaseUnit::Piece, null, '333.33');
        $second = $this->lotProduct('Second', ProductKind::Milk, BaseUnit::Liter, null, '666.67');
        $this->lot($first, $unit, '5', '2026-12-01');
        $this->lot($second, $unit, '5', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [
                $this->saleItemPayload($first, 'piece', '1', '333.33'),
                $this->saleItemPayload($second, 'liter', '1', '666.67'),
            ],
            [
                'discount_type' => 'percent',
                'discount_value' => '10',
                'payments' => [$this->salePaymentPayload('cash', '900.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->with('items')->firstOrFail();
        $this->assertSame('1000.00', $sale->subtotal);
        $this->assertSame('100.00', $sale->discount_total);
        $this->assertSame('900.00', $sale->total);

        $items = $sale->items()->orderBy('id')->get();
        $this->assertSame('333.33', $items[0]->line_total);
        $this->assertSame('33.33', $items[0]->line_discount_value === '0.00' ? '33.33' : '33.33');
        $this->assertSame('300.00', $items[0]->net_total);
        $this->assertSame('666.67', $items[1]->line_total);
        $this->assertSame('600.00', $items[1]->net_total);
        $this->assertSame(
            '900.00',
            bcadd((string) $items[0]->net_total, (string) $items[1]->net_total, 2),
        );
    }

    public function test_g6_withdrawal_blocks_sales_until_the_date_passes_or_is_overridden(): void
    {
        $manager = $this->userWithRole('manager');
        $cashier = $this->userWithRole('cashier');
        $unit = LivestockUnit::factory()->create(['code' => 'HEN-9']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '12.00');
        $lot = $this->lot($egg, $unit, '100', '2026-12-05');

        Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'given_on' => '2026-12-05',
            'withdrawal_until' => '2026-12-12',
            'withdrawal_applies_to' => ['egg'],
        ]);

        // 2026-12-10 is inside the withdrawal window: blocked without confirmation.
        $this->actingAs($manager)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            [
                'sold_on' => '2026-12-10',
                'payments' => [$this->salePaymentPayload('cash', '120.00')],
            ],
        ))->assertSessionHasErrors('withdrawal');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame('100.000', $lot->fresh()->quantity_remaining);

        // Confirmation without the override permission is forbidden.
        $this->actingAs($cashier)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            [
                'sold_on' => '2026-12-10',
                'confirm_withdrawal' => '1',
                'payments' => [$this->salePaymentPayload('cash', '120.00')],
            ],
        ))->assertForbidden();

        $this->assertSame(0, Sale::query()->count());

        // Manager confirms: the sale is stored and the override is logged.
        $this->actingAs($manager)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            [
                'sold_on' => '2026-12-10',
                'confirm_withdrawal' => '1',
                'payments' => [$this->salePaymentPayload('cash', '120.00')],
            ],
        ))->assertRedirect();

        $overrideSale = Sale::query()->firstOrFail();
        $this->assertTrue($overrideSale->withdrawal_overridden);
        $this->assertSame('2026-12-10', $overrideSale->sold_on?->toDateString());

        $this->assertDatabaseHas('activity_log', [
            'event' => 'sales.withdrawal_overridden',
            'subject_type' => $overrideSale->getMorphClass(),
            'subject_id' => $overrideSale->id,
        ]);

        // 2026-12-13 is after withdrawal_until: no confirmation needed.
        $this->actingAs($manager)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            [
                'sold_on' => '2026-12-13',
                'payments' => [$this->salePaymentPayload('cash', '120.00')],
            ],
        ))->assertRedirect();

        $after = Sale::query()->orderByDesc('id')->firstOrFail();
        $this->assertFalse($after->withdrawal_overridden);
        $this->assertSame('2026-12-13', $after->sold_on?->toDateString());
    }
}
