<?php

namespace Tests\Feature\M5;

use App\Enums\ItemStockMovementType;
use App\Enums\ItemUnit;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\LivestockUnit;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class FeedingTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_feeding_snapshots_cost_and_stock_from_weighted_average(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $feed = Item::factory()->create([
            'name_en' => 'Layer feed',
            'unit' => ItemUnit::Kg->value,
            'reorder_level' => '0.000',
        ]);

        $this->buy($owner, $feed, '100', '50');
        $this->buy($owner, $feed, '100', '60');

        $stock = app(ItemStockService::class);
        $this->assertSame('200.000', $stock->currentQuantity($feed));
        $this->assertSame('55.0000', $stock->currentAverageCost($feed));

        $this->actingAs($owner)->post(route('feedings.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '50',
            'notes' => 'Morning feed',
        ])->assertRedirect(route('feedings.index'));

        $feeding = Feeding::query()->firstOrFail();
        $this->assertSame('55.0000', $feeding->unit_cost);
        $this->assertSame('2750.00', $feeding->total_cost);
        $this->assertSame($owner->id, $feeding->created_by);
        $this->assertSame('150.000', $stock->currentQuantity($feed));
        $this->assertSame('55.0000', $stock->currentAverageCost($feed));

        $this->assertDatabaseHas('item_stock_movements', [
            'item_id' => $feed->id,
            'type' => ItemStockMovementType::Feeding->value,
            'quantity' => '-50.000',
            'unit_cost' => '55.0000',
            'running_qty' => '150.000',
            'reference_type' => $feeding->getMorphClass(),
            'reference_id' => $feeding->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'feedings.created',
            'subject_type' => $feeding->getMorphClass(),
            'subject_id' => $feeding->id,
        ]);

        // Negative stock is rejected with 422 naming item and shortage, writing nothing.
        $this->actingAs($owner)->post(route('feedings.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '151',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, Feeding::query()->count());
        $this->assertSame(3, ItemStockMovement::query()->where('item_id', $feed->id)->count());
        $this->assertSame('150.000', $stock->currentQuantity($feed));
    }

    public function test_feeding_validation_rejects_bad_input(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $feed = Item::factory()->create();

        $this->actingAs($owner)->post(route('feedings.store'), [
            'livestock_unit_id' => 999999,
            'item_id' => 999999,
            'fed_on' => now()->addDay()->toDateString(),
            'quantity' => '0',
            'notes' => str_repeat('a', 2001),
        ])->assertSessionHasErrors(['livestock_unit_id', 'item_id', 'fed_on', 'quantity', 'notes']);

        $this->assertSame(0, Feeding::query()->count());
    }

    public function test_voiding_feeding_restores_stock_writes_reversal_and_audit(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $feed = Item::factory()->create(['reorder_level' => '0.000']);

        $this->buy($owner, $feed, '100', '50');

        $this->actingAs($owner)->post(route('feedings.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '50',
        ])->assertRedirect();

        $first = Feeding::query()->orderBy('id')->firstOrFail();

        $this->actingAs($owner)->post(route('feedings.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '10',
        ])->assertRedirect();

        $stock = app(ItemStockService::class);
        $this->assertSame('40.000', $stock->currentQuantity($feed));

        $this->actingAs($owner)
            ->post(route('feedings.void', $first), ['void_reason' => 'Wrong quantity entered'])
            ->assertRedirect(route('feedings.index'))
            ->assertSessionHas('status');

        $first->refresh();
        $this->assertNotNull($first->voided_at);
        $this->assertSame('Wrong quantity entered', $first->void_reason);
        $this->assertSame($owner->id, $first->voided_by);

        // Reversal adds the consumed quantity back while preserving the later feeding.
        $this->assertSame('90.000', $stock->currentQuantity($feed));
        $this->assertSame('50.0000', $stock->currentAverageCost($feed));

        $reversal = ItemStockMovement::query()
            ->where('item_id', $feed->id)
            ->where('type', ItemStockMovementType::Reversal->value)
            ->firstOrFail();
        $this->assertSame('50.000', $reversal->quantity);
        $this->assertSame('50.0000', $reversal->running_avg_cost);
        $this->assertSame('90.000', $reversal->running_qty);
        $this->assertSame($first->id, $reversal->reference_id);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'feedings.voided',
            'subject_type' => $first->getMorphClass(),
            'subject_id' => $first->id,
        ]);

        // Voiding again is rejected and writes no extra movement.
        $this->actingAs($owner)
            ->post(route('feedings.void', $first), ['void_reason' => 'Again'])
            ->assertSessionHasErrors('void_reason');

        $this->assertSame(4, ItemStockMovement::query()->where('item_id', $feed->id)->count());
    }

    public function test_void_requires_a_reason(): void
    {
        $owner = $this->userWithRole('owner');
        $feeding = Feeding::factory()->create();

        $this->actingAs($owner)
            ->post(route('feedings.void', $feeding), ['void_reason' => ''])
            ->assertSessionHasErrors('void_reason');

        $this->assertNull($feeding->fresh()->voided_at);
    }

    private function buy($owner, Item $item, string $quantity, string $unitPrice): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'paid_amount' => '0',
            'items' => [
                ['item_id' => $item->id, 'quantity' => $quantity, 'unit_price' => $unitPrice],
            ],
        ])->assertRedirect();
    }
}
