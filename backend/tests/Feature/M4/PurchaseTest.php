<?php

namespace Tests\Feature\M4;

use App\Enums\ItemStockMovementType;
use App\Enums\ItemUnit;
use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_g1_weighted_average_cost_and_feeding_cost_match_the_rule_exactly(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create([
            'name_en' => 'Layer feed',
            'unit' => ItemUnit::Kg->value,
            'reorder_level' => '0.000',
        ]);

        $today = now()->toDateString();
        $period = now()->format('Ym');

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => $today,
            'paid_amount' => '0',
            'items' => [
                ['item_id' => $item->id, 'quantity' => '100', 'unit_price' => '50'],
            ],
        ])->assertRedirect();

        $first = Purchase::query()->orderBy('id')->firstOrFail();
        $this->assertSame('PUR-'.$period.'-0001', $first->purchase_no);
        $this->assertSame('5000.00', $first->total);

        $stock = app(ItemStockService::class);
        $this->assertSame('100.000', $stock->currentQuantity($item));
        $this->assertSame('50.0000', $stock->currentAverageCost($item));

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => $today,
            'paid_amount' => '6000',
            'items' => [
                ['item_id' => $item->id, 'quantity' => '100', 'unit_price' => '60'],
            ],
        ])->assertRedirect();

        $second = Purchase::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('PUR-'.$period.'-0002', $second->purchase_no);
        $this->assertSame('6000.00', $second->total);
        $this->assertSame('200.000', $stock->currentQuantity($item));
        $this->assertSame('55.0000', $stock->currentAverageCost($item));

        $feeding = $stock->consume($item, '50.000', $today, $second, ItemStockMovementType::Feeding);

        $this->assertSame('55.0000', $feeding['unit_cost']);
        $this->assertSame('2750.00', $feeding['total_cost']);
        $this->assertSame('150.000', $stock->currentQuantity($item));
        $this->assertSame('55.0000', $stock->currentAverageCost($item));

        $this->assertDatabaseHas('item_stock_movements', [
            'item_id' => $item->id,
            'type' => ItemStockMovementType::Feeding->value,
            'quantity' => '-50.000',
            'unit_cost' => '55.0000',
            'running_qty' => '150.000',
            'running_avg_cost' => '55.0000',
        ]);

        $movements = ItemStockMovement::query()
            ->where('item_id', $item->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $movements);
        $this->assertSame('100.000', $movements[0]->running_qty);
        $this->assertSame('50.0000', $movements[0]->running_avg_cost);
        $this->assertSame('200.000', $movements[1]->running_qty);
        $this->assertSame('55.0000', $movements[1]->running_avg_cost);

        try {
            $stock->consume($item, '151.000', $today, $second, ItemStockMovementType::Feeding);
            $this->fail('Consuming more than the available stock must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(422, $exception->status);
            $this->assertArrayHasKey('quantity', $exception->errors());
            $this->assertStringContainsString('Layer feed', $exception->errors()['quantity'][0]);
            $this->assertStringContainsString('150.000', $exception->errors()['quantity'][0]);
            $this->assertStringContainsString('151.000', $exception->errors()['quantity'][0]);
        }

        $this->assertSame('150.000', $stock->currentQuantity($item));
        $this->assertSame(3, ItemStockMovement::query()->where('item_id', $item->id)->count());
    }

    public function test_total_is_the_sum_of_rounded_line_totals(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $feed = Item::factory()->create();
        $medicine = Item::factory()->create();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'paid_amount' => '3.12',
            'items' => [
                ['item_id' => $feed->id, 'quantity' => '3.333', 'unit_price' => '0.3333'],
                ['item_id' => $medicine->id, 'quantity' => '1', 'unit_price' => '2.005'],
            ],
        ])->assertRedirect();

        $purchase = Purchase::query()->orderByDesc('id')->firstOrFail();
        $lines = $purchase->items()->orderBy('id')->get();

        $this->assertSame('1.11', $lines[0]->line_total);
        $this->assertSame('2.01', $lines[1]->line_total);
        $this->assertSame('3.12', $purchase->total);
    }

    public function test_purchase_numbers_reset_per_month(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();

        $previousMonth = now()->subMonthNoOverflow();
        $previousPeriod = $previousMonth->format('Ym');

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => $previousMonth->toDateString(),
            'paid_amount' => '0',
            'items' => [
                ['item_id' => $item->id, 'quantity' => '1', 'unit_price' => '10'],
            ],
        ])->assertRedirect();

        $purchase = Purchase::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('PUR-'.$previousPeriod.'-0001', $purchase->purchase_no);
    }

    public function test_purchase_requires_valid_header_and_lines(): void
    {
        $owner = $this->userWithRole('owner');
        $item = Item::factory()->create();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => 999999,
            'purchased_on' => now()->addDay()->toDateString(),
            'paid_amount' => '-1',
            'items' => [
                ['item_id' => $item->id, 'quantity' => '0', 'unit_price' => '-5'],
            ],
        ])->assertSessionHasErrors([
            'supplier_id',
            'purchased_on',
            'paid_amount',
            'items.0.quantity',
            'items.0.unit_price',
        ]);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => Supplier::factory()->create()->id,
            'purchased_on' => now()->toDateString(),
            'items' => [],
        ])->assertSessionHasErrors(['items']);
    }

    public function test_the_same_item_cannot_appear_twice_on_one_purchase(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'items' => [
                ['item_id' => $item->id, 'quantity' => '1', 'unit_price' => '10'],
                ['item_id' => $item->id, 'quantity' => '2', 'unit_price' => '20'],
            ],
        ])->assertSessionHasErrors(['items.1.item_id']);
    }

    public function test_paid_amount_cannot_exceed_the_purchase_total(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'paid_amount' => '100.01',
            'items' => [
                ['item_id' => $item->id, 'quantity' => '1', 'unit_price' => '100'],
            ],
        ])->assertSessionHasErrors(['paid_amount']);

        $this->assertSame(0, Purchase::query()->count());
        $this->assertSame(0, ItemStockMovement::query()->count());
    }
}
