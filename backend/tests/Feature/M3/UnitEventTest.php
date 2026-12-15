<?php

namespace Tests\Feature\M3;

use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\Shed;
use App\Models\Supplier;
use App\Models\UnitEvent;
use App\Services\Accounting\UnitQuantityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class UnitEventTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_can_record_purchase_and_quantity_increases(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'purchase',
            'occurred_on' => now()->toDateString(),
            'quantity' => '10',
            'amount' => '1000',
            'transport_cost' => '50.5',
            'supplier_id' => $supplier->id,
            'notes' => 'Initial purchase',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $event = UnitEvent::query()->where('livestock_unit_id', $unit->id)->firstOrFail();

        $this->assertSame('purchase', $event->type->value);
        $this->assertSame('10.000', $event->quantity);
        $this->assertSame('1000.00', $event->amount);
        $this->assertSame('50.50', $event->transport_cost);
        $this->assertSame($supplier->id, $event->supplier_id);
        $this->assertSame('10.000', app(UnitQuantityService::class)->currentQuantity($unit));

        $this->assertDatabaseHas('activity_log', [
            'event' => 'unit_events.created',
            'subject_type' => $event->getMorphClass(),
            'subject_id' => $event->id,
        ]);
    }

    public function test_birth_creates_a_child_unit_with_dam_id(): void
    {
        $owner = $this->userWithRole('owner');
        $dam = LivestockUnit::factory()->individual()->create();

        $response = $this->actingAs($owner)->post(route('livestock-units.events.store', $dam), [
            'type' => 'birth',
            'occurred_on' => now()->toDateString(),
            'quantity' => '1',
            'child_code' => 'CALF-2026-001',
            'child_sex' => 'female',
            'child_weight_kg' => '25',
            'notes' => 'Healthy calf',
        ]);

        $child = LivestockUnit::query()->where('code', 'CALF-2026-001')->firstOrFail();

        $response->assertRedirect(route('livestock-units.show', $child));

        $this->assertSame($dam->id, $child->dam_id);
        $this->assertSame($dam->species_id, $child->species_id);
        $this->assertSame('female', $child->sex->value);
        $this->assertSame($dam->tracking_mode->value, $child->tracking_mode->value);
        $this->assertNotNull($child->dob);

        $birthEvent = UnitEvent::query()
            ->where('livestock_unit_id', $child->id)
            ->where('type', 'birth')
            ->firstOrFail();

        $this->assertSame('1.000', $birthEvent->quantity);
        $this->assertSame('25.000', $birthEvent->weight_kg);
        $this->assertSame('1.000', app(UnitQuantityService::class)->currentQuantity($child));
        $this->assertSame('0.000', app(UnitQuantityService::class)->currentQuantity($dam));
        $this->assertDatabaseHas('activity_log', ['event' => 'livestock_units.created', 'subject_id' => $child->id]);
        $this->assertDatabaseHas('activity_log', ['event' => 'unit_events.created', 'subject_id' => $birthEvent->id]);
    }

    public function test_birth_generates_a_unique_child_code_when_omitted(): void
    {
        $owner = $this->userWithRole('owner');
        $dam = LivestockUnit::factory()->individual()->create();

        $this->actingAs($owner)->post(route('livestock-units.events.store', $dam), [
            'type' => 'birth',
            'occurred_on' => now()->toDateString(),
            'quantity' => '1',
        ])->assertRedirect();

        $child = LivestockUnit::query()->where('dam_id', $dam->id)->firstOrFail();

        $this->assertNotSame('', $child->code);
        $this->assertNotNull($child->started_on);
    }

    public function test_worker_can_only_add_death_and_weight_events(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create();

        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
        ]);

        $this->actingAs($worker)->post(route('livestock-units.events.store', $unit), [
            'type' => 'death',
            'occurred_on' => now()->toDateString(),
            'quantity' => '2',
            'cause' => 'Illness',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $this->actingAs($worker)->post(route('livestock-units.events.store', $unit), [
            'type' => 'weight',
            'occurred_on' => now()->toDateString(),
            'weight_kg' => '1.5',
        ])->assertRedirect(route('livestock-units.show', $unit));

        foreach ([
            ['type' => 'purchase', 'quantity' => '1'],
            ['type' => 'birth', 'quantity' => '1'],
            ['type' => 'cull', 'quantity' => '1'],
            ['type' => 'transfer', 'from_shed_id' => Shed::factory()->create()->id],
        ] as $payload) {
            $this->actingAs($worker)
                ->post(route('livestock-units.events.store', $unit), array_merge([
                    'occurred_on' => now()->toDateString(),
                ], $payload))
                ->assertForbidden();
        }

        $this->assertSame(3, UnitEvent::query()->where('livestock_unit_id', $unit->id)->count());
        $this->assertSame('8.000', app(UnitQuantityService::class)->currentQuantity($unit));
        $this->assertDatabaseHas('activity_log', ['event' => 'unit_events.created']);
    }

    public function test_cashier_cannot_add_any_event(): void
    {
        $cashier = $this->userWithRole('cashier');
        $unit = LivestockUnit::factory()->create();

        foreach (['death', 'weight', 'purchase'] as $type) {
            $this->actingAs($cashier)->post(route('livestock-units.events.store', $unit), [
                'type' => $type,
                'occurred_on' => now()->toDateString(),
                'quantity' => '1',
                'weight_kg' => '1',
            ])->assertForbidden();
        }

        $this->assertDatabaseCount('unit_events', 0);
    }

    public function test_quantity_never_goes_below_zero(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();

        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '3.000',
        ]);

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'death',
            'occurred_on' => now()->toDateString(),
            'quantity' => '4',
        ])->assertSessionHasErrors(['quantity']);

        $this->assertSame(1, UnitEvent::query()->where('livestock_unit_id', $unit->id)->count());
        $this->assertSame('3.000', app(UnitQuantityService::class)->currentQuantity($unit));

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'cull',
            'occurred_on' => now()->toDateString(),
            'quantity' => '4',
        ])->assertSessionHasErrors(['quantity']);

        $this->assertSame(1, UnitEvent::query()->where('livestock_unit_id', $unit->id)->count());
    }

    public function test_owner_can_record_transfer_and_cull_without_changing_transfer_quantity(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $fromShed = Shed::factory()->create();
        $toShed = Shed::factory()->create();

        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
        ]);

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'transfer',
            'occurred_on' => now()->toDateString(),
            'from_shed_id' => $fromShed->id,
            'to_shed_id' => $toShed->id,
            'quantity' => '4',
            'cause' => 'Move to grower shed',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $this->assertSame('10.000', app(UnitQuantityService::class)->currentQuantity($unit));

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'cull',
            'occurred_on' => now()->toDateString(),
            'quantity' => '2',
            'cause' => 'Weak birds',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $this->assertSame('8.000', app(UnitQuantityService::class)->currentQuantity($unit));
    }

    public function test_transfer_requires_a_source_or_destination_location(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'transfer',
            'occurred_on' => now()->toDateString(),
        ])->assertSessionHasErrors(['transfer_location']);
    }

    public function test_event_void_reverses_quantity_and_is_audited(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();

        $purchase = UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
        ]);
        $death = UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Death->value,
            'quantity' => '4.000',
        ]);

        $this->assertSame('6.000', app(UnitQuantityService::class)->currentQuantity($unit));

        $this->actingAs($owner)->post(route('livestock-units.events.void', [$unit, $death]), [
            'void_reason' => 'Entered twice',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $death->refresh();

        $this->assertNotNull($death->voided_at);
        $this->assertSame('Entered twice', $death->void_reason);
        $this->assertSame($owner->id, $death->voided_by);
        $this->assertSame('10.000', app(UnitQuantityService::class)->currentQuantity($unit));

        $this->assertDatabaseHas('activity_log', [
            'event' => 'unit_events.voided',
            'subject_type' => $death->getMorphClass(),
            'subject_id' => $death->id,
        ]);

        $this->actingAs($owner)->post(route('livestock-units.events.void', [$unit, $death]), [
            'void_reason' => 'Again',
        ])->assertSessionHasErrors(['void_reason']);

        $this->assertNull($purchase->fresh()->voided_at);
    }

    public function test_void_requires_reason_permission_and_matching_unit(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create();
        $otherUnit = LivestockUnit::factory()->create();

        $event = UnitEvent::factory()->for($unit, 'livestockUnit')->create();

        $this->actingAs($owner)->post(route('livestock-units.events.void', [$unit, $event]), [
            'void_reason' => '',
        ])->assertSessionHasErrors(['void_reason']);

        $this->actingAs($worker)->post(route('livestock-units.events.void', [$unit, $event]), [
            'void_reason' => 'Not allowed',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('livestock-units.events.void', [$otherUnit, $event]), [
            'void_reason' => 'Wrong unit',
        ])->assertNotFound();

        $this->assertNull($event->fresh()->voided_at);
    }
}
