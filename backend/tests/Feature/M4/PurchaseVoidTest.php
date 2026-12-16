<?php

namespace Tests\Feature\M4;

use App\Enums\ItemStockMovementType;
use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class PurchaseVoidTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_void_restores_the_stock_and_average_cost_before_the_purchase(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();

        $today = now()->toDateString();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => $today,
            'items' => [['item_id' => $item->id, 'quantity' => '100', 'unit_price' => '50']],
        ])->assertRedirect();

        $first = Purchase::query()->orderBy('id')->firstOrFail();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => $today,
            'items' => [['item_id' => $item->id, 'quantity' => '50', 'unit_price' => '80']],
        ])->assertRedirect();

        $second = Purchase::query()->orderByDesc('id')->firstOrFail();

        $stock = app(ItemStockService::class);
        $this->assertSame('150.000', $stock->currentQuantity($item));
        $this->assertSame('60.0000', $stock->currentAverageCost($item));

        $this->actingAs($owner)
            ->post(route('purchases.void', $second), ['void_reason' => 'Wrong supplier invoice'])
            ->assertRedirect(route('purchases.show', $second))
            ->assertSessionHas('status');

        $second->refresh();

        $this->assertNotNull($second->voided_at);
        $this->assertSame('Wrong supplier invoice', $second->void_reason);
        $this->assertSame($owner->id, $second->voided_by);
        $this->assertSame('100.000', $stock->currentQuantity($item));
        $this->assertSame('50.0000', $stock->currentAverageCost($item));

        $reversal = ItemStockMovement::query()
            ->where('item_id', $item->id)
            ->where('type', ItemStockMovementType::Reversal->value)
            ->firstOrFail();

        $this->assertSame('-50.000', $reversal->quantity);
        $this->assertSame('80.0000', $reversal->unit_cost);
        $this->assertSame('100.000', $reversal->running_qty);
        $this->assertSame('50.0000', $reversal->running_avg_cost);
        $this->assertSame($second->id, $reversal->reference_id);

        // The original purchase movement is never edited or deleted.
        $this->assertDatabaseHas('item_stock_movements', [
            'item_id' => $item->id,
            'type' => ItemStockMovementType::Purchase->value,
            'quantity' => '50.000',
            'reference_id' => $second->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'purchases.voided',
            'subject_type' => $second->getMorphClass(),
            'subject_id' => $second->id,
        ]);

        // R4: a purchase can only be voided while no later movement of the item exists.
        $this->actingAs($owner)
            ->post(route('purchases.void', $first), ['void_reason' => 'Duplicate entry'])
            ->assertSessionHasErrors('void_reason');

        $this->assertNull($first->fresh()->voided_at);
    }

    public function test_void_is_blocked_after_a_later_movement_of_the_item(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();
        $today = now()->toDateString();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => $today,
            'items' => [['item_id' => $item->id, 'quantity' => '100', 'unit_price' => '50']],
        ])->assertRedirect();

        $purchase = Purchase::query()->orderByDesc('id')->firstOrFail();

        app(ItemStockService::class)->consume($item, '10.000', $today, $purchase);

        $this->actingAs($owner)
            ->post(route('purchases.void', $purchase), ['void_reason' => 'Too late'])
            ->assertSessionHasErrors('void_reason');

        $purchase->refresh();

        $this->assertNull($purchase->voided_at);
        $this->assertSame(2, ItemStockMovement::query()->where('item_id', $item->id)->count());
        $this->assertSame('90.000', app(ItemStockService::class)->currentQuantity($item));
    }

    public function test_a_purchase_cannot_be_voided_twice(): void
    {
        $owner = $this->userWithRole('owner');
        $purchase = Purchase::factory()->voided()->create();

        $this->actingAs($owner)
            ->post(route('purchases.void', $purchase), ['void_reason' => 'Again'])
            ->assertSessionHasErrors('void_reason');
    }

    public function test_void_requires_a_reason(): void
    {
        $owner = $this->userWithRole('owner');
        $purchase = Purchase::factory()->create();

        $this->actingAs($owner)
            ->post(route('purchases.void', $purchase), ['void_reason' => ''])
            ->assertSessionHasErrors('void_reason');

        $purchase->refresh();
        $this->assertNull($purchase->voided_at);
    }
}
