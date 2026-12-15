<?php

namespace Tests\Feature\M3;

use App\Enums\LivestockStatus;
use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\UnitEvent;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Livestock\UnitAgeService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class UnitQuantityStatusTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_quantity_is_sum_of_inflows_minus_outflows_and_ignores_neutral_events(): void
    {
        $unit = LivestockUnit::factory()->create();
        $events = [
            ['type' => UnitEventType::Purchase->value, 'quantity' => '100.000'],
            ['type' => UnitEventType::Birth->value, 'quantity' => '5.000'],
            ['type' => UnitEventType::Death->value, 'quantity' => '3.000'],
            ['type' => UnitEventType::Cull->value, 'quantity' => '2.000'],
            ['type' => UnitEventType::Weight->value, 'quantity' => '50.000', 'weight_kg' => '20.000'],
            ['type' => UnitEventType::Transfer->value, 'quantity' => '4.000'],
            ['type' => UnitEventType::Adjustment->value, 'quantity' => '7.000'],
        ];

        foreach ($events as $attributes) {
            UnitEvent::factory()->for($unit, 'livestockUnit')->create($attributes);
        }

        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Death->value,
            'quantity' => '10.000',
            'voided_at' => now(),
            'void_reason' => 'Voided death',
        ]);

        $service = app(UnitQuantityService::class);

        $this->assertSame('100.000', $service->currentQuantity($unit));
        $this->assertSame('100.000', $service->currentQuantityFromEvents($unit->events));
    }

    public function test_outflow_cannot_take_quantity_below_zero(): void
    {
        $unit = LivestockUnit::factory()->create();
        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '5.000',
        ]);

        $service = app(UnitQuantityService::class);

        try {
            $service->assertOutflowAllowed($unit, UnitEventType::Death, '6.000');
            $this->fail('Expected a validation exception for negative quantity.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $service->assertOutflowAllowed($unit, UnitEventType::Death, '5.000');
        $this->addToAssertionCount(1);
    }

    public function test_status_transitions_from_sale_outflows(): void
    {
        $unit = LivestockUnit::factory()->create();
        $service = app(UnitQuantityService::class);

        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
        ]);

        $this->assertSame(LivestockStatus::Running, $unit->fresh()->status);

        $saleOne = UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Sale->value,
            'quantity' => '4.000',
        ]);

        $this->assertSame(LivestockStatus::PartiallySold, $service->syncStatus($unit));
        $this->assertSame('partially_sold', $unit->fresh()->status->value);

        $saleTwo = UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Sale->value,
            'quantity' => '6.000',
        ]);

        $this->assertSame(LivestockStatus::SoldOut, $service->syncStatus($unit));
        $this->assertSame('sold_out', $unit->fresh()->status->value);

        $saleTwo->voided_at = now();
        $saleTwo->void_reason = 'Void sale';
        $saleTwo->save();

        $this->assertSame(LivestockStatus::PartiallySold, $service->syncStatus($unit));

        $saleOne->voided_at = now();
        $saleOne->void_reason = 'Void sale';
        $saleOne->save();

        $this->assertSame(LivestockStatus::Running, $service->syncStatus($unit));
        $this->assertSame('running', $unit->fresh()->status->value);
    }

    public function test_closed_status_is_manual_and_stays_closed(): void
    {
        $unit = LivestockUnit::factory()->create(['status' => LivestockStatus::Closed->value]);
        $service = app(UnitQuantityService::class);

        $this->assertSame(LivestockStatus::Closed, $service->syncStatus($unit));
        $this->assertSame('closed', $unit->fresh()->status->value);
    }

    public function test_close_requires_zero_quantity_or_confirmation(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '5.000',
        ]);

        $this->actingAs($owner)->post(route('livestock-units.close', $unit), [
            'confirm' => '0',
        ])->assertSessionHasErrors(['confirm']);

        $this->assertSame('running', $unit->fresh()->status->value);

        $this->actingAs($owner)->post(route('livestock-units.close', $unit), [
            'confirm' => '1',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $unit->refresh();

        $this->assertSame('closed', $unit->status->value);
        $this->assertNotNull($unit->closed_on);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'livestock_units.closed',
            'subject_id' => $unit->id,
        ]);

        $this->actingAs($owner)->post(route('livestock-units.close', $unit), [
            'confirm' => '1',
        ])->assertSessionHasErrors(['status']);
    }

    public function test_unit_with_zero_quantity_can_close_without_confirmation(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();

        $this->actingAs($owner)->post(route('livestock-units.close', $unit), [
            'confirm' => '0',
        ])->assertRedirect(route('livestock-units.show', $unit));

        $this->assertSame('closed', $unit->fresh()->status->value);
    }

    public function test_age_service_computes_months_and_days_from_dates(): void
    {
        $service = app(UnitAgeService::class);

        $individual = new LivestockUnit([
            'dob' => '2026-01-15',
            'started_on' => '2026-01-15',
        ]);

        $age = $service->forUnit($individual, CarbonImmutable::parse('2026-04-20'));

        $this->assertSame(3, $age['months']);
        $this->assertSame(5, $age['days']);

        $closed = new LivestockUnit([
            'started_on' => '2026-01-01',
            'closed_on' => '2026-03-01',
        ]);

        $closedAge = $service->forUnit($closed, CarbonImmutable::parse('2026-12-31'));

        $this->assertSame(2, $closedAge['months']);
        $this->assertSame(0, $closedAge['days']);
    }
}
