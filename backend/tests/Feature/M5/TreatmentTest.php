<?php

namespace Tests\Feature\M5;

use App\Enums\ItemStockMovementType;
use App\Enums\TreatmentKind;
use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\LivestockUnit;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class TreatmentTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_treatment_snapshots_cost_and_stores_withdrawal_fields(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $vaccine = Item::factory()->create(['reorder_level' => '0.000']);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => Supplier::factory()->create()->id,
            'purchased_on' => now()->toDateString(),
            'paid_amount' => '0',
            'items' => [
                ['item_id' => $vaccine->id, 'quantity' => '10', 'unit_price' => '25'],
            ],
        ])->assertRedirect();

        $givenOn = now()->toDateString();
        $withdrawalUntil = now()->addDays(7)->toDateString();

        $this->actingAs($owner)->post(route('treatments.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $vaccine->id,
            'kind' => TreatmentKind::Vaccination->value,
            'given_on' => $givenOn,
            'dose_text' => '0.5 ml subcutaneous',
            'quantity' => '2',
            'withdrawal_until' => $withdrawalUntil,
            'withdrawal_applies_to' => ['meat', 'egg'],
            'next_due_on' => now()->addDays(21)->toDateString(),
            'notes' => 'Booster in three weeks',
        ])->assertRedirect(route('treatments.index'));

        $treatment = Treatment::query()->firstOrFail();
        $this->assertSame(TreatmentKind::Vaccination, $treatment->kind);
        $this->assertSame('25.0000', $treatment->unit_cost);
        $this->assertSame('50.00', $treatment->total_cost);
        $this->assertSame('egg', $treatment->withdrawal_applies_to[0]);
        $this->assertSame('meat', $treatment->withdrawal_applies_to[1]);
        $this->assertSame($withdrawalUntil, $treatment->withdrawal_until->toDateString());
        $this->assertSame($owner->id, $treatment->created_by);

        $stock = app(ItemStockService::class);
        $this->assertSame('8.000', $stock->currentQuantity($vaccine));

        $this->assertDatabaseHas('item_stock_movements', [
            'item_id' => $vaccine->id,
            'type' => ItemStockMovementType::Treatment->value,
            'quantity' => '-2.000',
            'unit_cost' => '25.0000',
            'running_qty' => '8.000',
            'reference_type' => $treatment->getMorphClass(),
            'reference_id' => $treatment->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'treatments.created',
            'subject_type' => $treatment->getMorphClass(),
            'subject_id' => $treatment->id,
        ]);
    }

    public function test_treatment_withdrawal_validation_requires_paired_fields(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $medicine = Item::factory()->create();

        // withdrawal_until without applies_to
        $this->actingAs($owner)->post(route('treatments.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'kind' => TreatmentKind::Treatment->value,
            'given_on' => now()->toDateString(),
            'dose_text' => '5 ml',
            'quantity' => '1',
            'withdrawal_until' => now()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors('withdrawal_applies_to');

        // applies_to without withdrawal_until
        $this->actingAs($owner)->post(route('treatments.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'kind' => TreatmentKind::Treatment->value,
            'given_on' => now()->toDateString(),
            'dose_text' => '5 ml',
            'quantity' => '1',
            'withdrawal_applies_to' => ['milk'],
        ])->assertSessionHasErrors('withdrawal_until');

        // withdrawal date before given_on
        $this->actingAs($owner)->post(route('treatments.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'kind' => TreatmentKind::Treatment->value,
            'given_on' => now()->toDateString(),
            'dose_text' => '5 ml',
            'quantity' => '1',
            'withdrawal_until' => now()->subDay()->toDateString(),
            'withdrawal_applies_to' => ['milk'],
        ])->assertSessionHasErrors('withdrawal_until');

        // unknown withdrawal type and missing required fields
        $this->actingAs($owner)->post(route('treatments.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'kind' => 'unknown',
            'given_on' => now()->addDay()->toDateString(),
            'dose_text' => '',
            'quantity' => '0',
            'withdrawal_until' => now()->toDateString(),
            'withdrawal_applies_to' => ['wool'],
        ])->assertSessionHasErrors([
            'kind',
            'given_on',
            'dose_text',
            'quantity',
            'withdrawal_applies_to.0',
        ]);

        $this->assertSame(0, Treatment::query()->count());
        $this->assertSame(0, ItemStockMovement::query()->count());
    }

    public function test_void_treatment_reverses_stock_and_logs_audit(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $medicine = Item::factory()->create(['reorder_level' => '0.000']);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => Supplier::factory()->create()->id,
            'purchased_on' => now()->toDateString(),
            'paid_amount' => '0',
            'items' => [
                ['item_id' => $medicine->id, 'quantity' => '20', 'unit_price' => '10'],
            ],
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('treatments.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'kind' => TreatmentKind::Treatment->value,
            'given_on' => now()->toDateString(),
            'dose_text' => '10 ml',
            'quantity' => '5',
        ])->assertRedirect();

        $treatment = Treatment::query()->firstOrFail();
        $stock = app(ItemStockService::class);
        $this->assertSame('15.000', $stock->currentQuantity($medicine));

        $this->actingAs($owner)
            ->post(route('treatments.void', $treatment), ['void_reason' => 'Wrong animal'])
            ->assertRedirect(route('treatments.index'))
            ->assertSessionHas('status');

        $treatment->refresh();
        $this->assertNotNull($treatment->voided_at);
        $this->assertSame('Wrong animal', $treatment->void_reason);
        $this->assertSame($owner->id, $treatment->voided_by);
        $this->assertSame('20.000', $stock->currentQuantity($medicine));
        $this->assertSame('10.0000', $stock->currentAverageCost($medicine));

        $this->assertDatabaseHas('item_stock_movements', [
            'item_id' => $medicine->id,
            'type' => ItemStockMovementType::Reversal->value,
            'quantity' => '5.000',
            'running_qty' => '20.000',
            'reference_type' => $treatment->getMorphClass(),
            'reference_id' => $treatment->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'treatments.voided',
            'subject_type' => $treatment->getMorphClass(),
            'subject_id' => $treatment->id,
        ]);

        $this->actingAs($owner)
            ->post(route('treatments.void', $treatment), ['void_reason' => 'Again'])
            ->assertSessionHasErrors('void_reason');

        $this->assertSame(3, ItemStockMovement::query()->where('item_id', $medicine->id)->count());
    }
}
