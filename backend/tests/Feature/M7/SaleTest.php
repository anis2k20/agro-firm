<?php

namespace Tests\Feature\M7;

use App\Enums\BaseUnit;
use App\Enums\LivestockStatus;
use App\Enums\ProductKind;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\SaleItemAllocation;
use App\Models\UnitEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_sale_converts_hali_to_base_units_and_records_split_payments(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'HEN-001']);
        $egg = $this->lotProduct(
            'Egg',
            ProductKind::Egg,
            BaseUnit::Piece,
            [['unit' => 'hali', 'factor' => '4']],
        );
        $lot = $this->lot($egg, $unit, '100', '2026-12-15');

        $response = $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'hali', '2', '10.00')],
            [
                'sold_on' => '2026-12-16',
                'payments' => [
                    $this->salePaymentPayload('cash', '50.00'),
                    $this->salePaymentPayload('bkash', '30.00'),
                ],
            ],
        ));

        $sale = Sale::query()->firstOrFail();

        $response->assertRedirect(route('sales.show', $sale))->assertSessionHas('status');

        $this->assertSame('INV-202612-0001', $sale->invoice_no);
        $this->assertNull($sale->customer_id);
        $this->assertSame('80.00', $sale->subtotal);
        $this->assertSame('0.00', $sale->discount_total);
        $this->assertSame('80.00', $sale->total);
        $this->assertSame('80.00', $sale->paid_total);
        $this->assertSame('0.00', $sale->due_amount);
        $this->assertSame('completed', $sale->status->value);
        $this->assertSame($owner->id, $sale->created_by);

        $item = $sale->items()->firstOrFail();
        $this->assertSame('hali', $item->entered_unit);
        $this->assertSame('2.000', $item->entered_qty);
        $this->assertSame('8.000', $item->base_qty);
        $this->assertSame('10.00', $item->unit_price);
        $this->assertSame('80.00', $item->line_total);
        $this->assertSame('80.00', $item->net_total);

        $allocation = $item->allocations()->firstOrFail();
        $this->assertSame($lot->id, $allocation->product_lot_id);
        $this->assertSame($unit->id, $allocation->livestock_unit_id);
        $this->assertSame('8.000', $allocation->quantity);
        $this->assertSame('80.00', $allocation->revenue);

        $this->assertSame('92.000', $lot->fresh()->quantity_remaining);

        $payments = $sale->payments()->orderBy('id')->get();
        $this->assertCount(2, $payments);
        $this->assertSame('cash', $payments[0]->method->value);
        $this->assertSame('50.00', $payments[0]->amount);
        $this->assertSame('sale_payment', $payments[0]->type->value);
        $this->assertSame('bkash', $payments[1]->method->value);
        $this->assertSame('30.00', $payments[1]->amount);
        $this->assertSame('2026-12-16', $payments[0]->paid_on?->toDateString());

        $this->assertDatabaseHas('activity_log', [
            'event' => 'sales.created',
            'subject_type' => $sale->getMorphClass(),
            'subject_id' => $sale->id,
        ]);
    }

    public function test_walk_in_sale_must_be_fully_paid(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $lot = $this->lot($egg, $unit, '100', '2026-12-15');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            ['payments' => [$this->salePaymentPayload('cash', '60.00')]],
        ))->assertSessionHasErrors('payments');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame('100.000', $lot->fresh()->quantity_remaining);
    }

    public function test_invoice_numbers_increment_per_month(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $this->lot($egg, $unit, '100', '2026-12-15');

        foreach (['1', '2'] as $quantity) {
            $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
                [$this->saleItemPayload($egg, 'piece', $quantity, '10.00')],
                [
                    'sold_on' => '2026-12-16',
                    'payments' => [$this->salePaymentPayload('cash', bcmul('10.00', $quantity, 2))],
                ],
            ))->assertRedirect();
        }

        $this->assertSame(
            ['INV-202612-0001', 'INV-202612-0002'],
            Sale::query()->orderBy('id')->pluck('invoice_no')->all(),
        );
    }

    public function test_direct_sale_consumes_one_unit_and_updates_its_status(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'CHK-001']);
        $bird = $this->directProduct();
        $this->stockUnit($unit, '10.000');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '3', '500.00', [
                'livestock_unit_id' => $unit->id,
            ])],
            ['payments' => [$this->salePaymentPayload('cash', '1500.00')]],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $item = $sale->items()->firstOrFail();

        $this->assertSame($unit->id, $item->livestock_unit_id);
        $this->assertSame('3.000', $item->base_qty);
        $this->assertSame('1500.00', $item->net_total);

        $allocation = $item->allocations()->firstOrFail();
        $this->assertNull($allocation->product_lot_id);
        $this->assertSame($unit->id, $allocation->livestock_unit_id);
        $this->assertSame('3.000', $allocation->quantity);
        $this->assertSame('1500.00', $allocation->revenue);

        $this->assertDatabaseHas('unit_events', [
            'livestock_unit_id' => $unit->id,
            'type' => 'sale',
            'quantity' => '3.000',
            'sale_item_id' => $item->id,
        ]);

        $this->assertSame(LivestockStatus::PartiallySold, $unit->fresh()->status);

        // Selling the remaining 7 birds closes the unit.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '7', '500.00', [
                'livestock_unit_id' => $unit->id,
            ])],
            ['payments' => [$this->salePaymentPayload('cash', '3500.00')]],
        ))->assertRedirect();

        $this->assertSame(LivestockStatus::SoldOut, $unit->fresh()->status);
        $this->assertSame(
            2,
            UnitEvent::query()
                ->where('livestock_unit_id', $unit->id)
                ->where('type', 'sale')
                ->count(),
        );
    }

    public function test_sale_rejects_insufficient_lot_stock_and_unknown_units(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $lot = $this->lot($egg, $unit, '100', '2026-12-15');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '200', '10.00')],
            ['payments' => [$this->salePaymentPayload('cash', '2000.00')]],
        ))->assertSessionHasErrors('items.0.entered_qty');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'crate', '1', '10.00')],
            ['payments' => [$this->salePaymentPayload('cash', '10.00')]],
        ))->assertSessionHasErrors('items.0.entered_unit');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(0, SaleItemAllocation::query()->count());
        $this->assertSame('100.000', $lot->fresh()->quantity_remaining);
    }

    public function test_direct_sale_rejects_more_than_the_unit_holds(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $bird = $this->directProduct();
        $this->stockUnit($unit, '10.000');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '20', '500.00', [
                'livestock_unit_id' => $unit->id,
            ])],
            ['payments' => [$this->salePaymentPayload('cash', '10000.00')]],
        ))->assertSessionHasErrors('items.0.entered_qty');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(0, UnitEvent::query()->where('type', 'sale')->count());
    }

    public function test_direct_product_requires_a_livestock_unit(): void
    {
        $owner = $this->userWithRole('owner');
        $bird = $this->directProduct();

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($bird, 'head', '1', '500.00')],
            ['payments' => [$this->salePaymentPayload('cash', '500.00')]],
        ))->assertSessionHasErrors('items.0.livestock_unit_id');

        $this->assertSame(0, Sale::query()->count());
    }

    public function test_credit_sale_uses_the_customer_and_default_limit_is_zero(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $this->lot($egg, $unit, '100', '2026-12-15');
        $customer = Customer::factory()->create();

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            [
                'customer_id' => $customer->id,
                'payments' => [$this->salePaymentPayload('cash', '50.00')],
            ],
        ))->assertSessionHasErrors('payments');

        $this->assertSame(0, Sale::query()->count());

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            [
                'customer_id' => $customer->id,
                'payments' => [$this->salePaymentPayload('cash', '100.00')],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame($customer->id, $sale->customer_id);
        $this->assertSame('0.00', $sale->due_amount);
    }

    public function test_sale_rejects_an_inactive_customer_and_a_future_date(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $this->lot($egg, $unit, '100', '2026-12-15');
        $customer = Customer::factory()->create(['is_active' => false]);

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            [
                'customer_id' => $customer->id,
                'payments' => [$this->salePaymentPayload('cash', '100.00')],
            ],
        ))->assertSessionHasErrors('customer_id');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            [
                'sold_on' => now()->addDay()->toDateString(),
                'payments' => [$this->salePaymentPayload('cash', '100.00')],
            ],
        ))->assertSessionHasErrors('sold_on');

        $this->assertSame(0, Sale::query()->count());
    }

    public function test_sale_pages_and_print_formats_render(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $this->lot($egg, $unit, '100', '2026-12-15');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            ['payments' => [$this->salePaymentPayload('cash', '120.00')]],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();

        $this->actingAs($owner)->get(route('sales.index'))
            ->assertOk()
            ->assertSee($sale->invoice_no);

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->invoice_no)
            ->assertSee('120.00');

        $this->actingAs($owner)->get(route('sales.print', ['sale' => $sale, 'format' => 'a4']))
            ->assertOk()
            ->assertSee($sale->invoice_no)
            ->assertSee('print-a4');

        $this->actingAs($owner)->get(route('sales.print', ['sale' => $sale, 'format' => 'thermal']))
            ->assertOk()
            ->assertSee('print-thermal');
    }
}
