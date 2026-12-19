<?php

namespace Tests\Feature\M6;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Production;
use App\Models\ProductLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_production_creates_a_lot_with_the_recorded_quantity(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece);
        $today = now()->toDateString();

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => $today,
            'quantity' => '120',
            'notes' => 'Morning collection',
        ])->assertRedirect(route('productions.index'))->assertSessionHas('status');

        $production = Production::query()->firstOrFail();
        $this->assertSame('120.000', $production->quantity);
        $this->assertSame($today, $production->produced_on?->toDateString());
        $this->assertSame($owner->id, $production->created_by);
        $this->assertNull($production->voided_at);

        $lot = ProductLot::query()->firstOrFail();
        $this->assertSame($egg->id, $lot->product_id);
        $this->assertSame($unit->id, $lot->livestock_unit_id);
        $this->assertSame($production->id, $lot->production_id);
        $this->assertSame($today, $lot->produced_on?->toDateString());
        $this->assertSame('120.000', $lot->quantity_in);
        $this->assertSame('120.000', $lot->quantity_remaining);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'productions.created',
            'subject_type' => $production->getMorphClass(),
            'subject_id' => $production->id,
        ]);

        // Today's production list shows the entry, the unit and the lot balance.
        $this->actingAs($owner)->get(route('productions.index'))
            ->assertOk()
            ->assertSee('120.000')
            ->assertSee('BAT-2026-001');
    }

    public function test_direct_products_cannot_be_produced_into_a_lot(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $bird = Product::factory()->create([
            'kind' => ProductKind::Bird->value,
            'stock_mode' => StockMode::Direct->value,
            'base_unit' => BaseUnit::Head->value,
        ]);

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $bird->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '10',
        ])->assertSessionHasErrors('product_id');

        $this->assertSame(0, Production::query()->count());
        $this->assertSame(0, ProductLot::query()->count());
    }

    public function test_voiding_a_production_reverses_an_untouched_lot(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $milk = $this->lotProduct('Milk', ProductKind::Milk, BaseUnit::Liter);

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $milk->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '25.5',
        ])->assertRedirect();

        $production = Production::query()->firstOrFail();
        $lot = ProductLot::query()->firstOrFail();
        $this->assertSame('25.500', $lot->quantity_in);

        $this->actingAs($owner)
            ->post(route('productions.void', $production), ['void_reason' => 'Wrong unit recorded'])
            ->assertRedirect(route('productions.index'))
            ->assertSessionHas('status');

        $production->refresh();
        $this->assertNotNull($production->voided_at);
        $this->assertSame('Wrong unit recorded', $production->void_reason);
        $this->assertSame($owner->id, $production->voided_by);

        // The lot row is kept (append-only) and its sellable balance is reversed.
        $lot->refresh();
        $this->assertSame('25.500', $lot->quantity_in);
        $this->assertSame('0.000', $lot->quantity_remaining);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'productions.voided',
            'subject_type' => $production->getMorphClass(),
            'subject_id' => $production->id,
        ]);

        $this->actingAs($owner)
            ->post(route('productions.void', $production), ['void_reason' => 'Again'])
            ->assertSessionHasErrors('production');

        $this->assertSame('0.000', $lot->fresh()->quantity_remaining);
    }

    public function test_void_production_is_blocked_when_the_lot_is_partly_consumed(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece);

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '120',
        ])->assertRedirect();

        $production = Production::query()->firstOrFail();
        $lot = ProductLot::query()->firstOrFail();

        // Stock has been drawn from the lot (a sale slice in M7).
        $lot->quantity_remaining = '90.000';
        $lot->save();

        $this->actingAs($owner)
            ->post(route('productions.void', $production), ['void_reason' => 'Mistake'])
            ->assertSessionHasErrors('production');

        $this->assertNull($production->fresh()->voided_at);
        $this->assertSame('90.000', $lot->fresh()->quantity_remaining);
        $this->assertSame('120.000', $lot->fresh()->quantity_in);
    }

    public function test_production_validation_rejects_bad_input(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => 999999,
            'product_id' => 999999,
            'produced_on' => now()->addDay()->toDateString(),
            'quantity' => '0',
            'notes' => str_repeat('a', 2001),
        ])->assertSessionHasErrors([
            'livestock_unit_id',
            'product_id',
            'produced_on',
            'quantity',
            'notes',
        ]);

        $this->assertSame(0, Production::query()->count());
        $this->assertSame(0, ProductLot::query()->count());
    }

    public function test_void_requires_a_reason(): void
    {
        $owner = $this->userWithRole('owner');
        $production = Production::factory()->create();
        ProductLot::factory()->forProduction($production)->create();

        $this->actingAs($owner)
            ->post(route('productions.void', $production), ['void_reason' => ''])
            ->assertSessionHasErrors('void_reason');

        $this->assertNull($production->fresh()->voided_at);
    }

    private function lotProduct(string $nameEn, ProductKind $kind, BaseUnit $baseUnit): Product
    {
        return Product::factory()->create([
            'name_en' => $nameEn,
            'name_bn' => $nameEn,
            'kind' => $kind->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => $baseUnit->value,
            'is_active' => true,
        ]);
    }
}
