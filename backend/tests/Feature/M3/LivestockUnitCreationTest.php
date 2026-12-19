<?php

namespace Tests\Feature\M3;

use App\Models\Breed;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Species;
use App\Models\UnitStocking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class LivestockUnitCreationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_can_create_a_batch_unit_and_it_is_audited(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create();

        $response = $this->actingAs($owner)->post('/livestock-units', [
            'code' => 'BAT-2026-001',
            'tracking_mode' => 'batch',
            'species_id' => $species->id,
            'started_on' => now()->toDateString(),
            'notes' => 'First batch',
            'created_by' => 999999,
        ]);

        $unit = LivestockUnit::query()->where('code', 'BAT-2026-001')->firstOrFail();

        $response->assertRedirect(route('livestock-units.show', $unit));
        $response->assertSessionHas('status');

        $this->assertSame('batch', $unit->tracking_mode->value);
        $this->assertSame('running', $unit->status->value);
        $this->assertSame($owner->id, $unit->created_by);
        $this->assertDatabaseCount('unit_stockings', 0);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'livestock_units.created',
            'subject_type' => $unit->getMorphClass(),
            'subject_id' => $unit->id,
        ]);

        $this->actingAs($owner)
            ->get(route('livestock-units.show', $unit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->where('unit.code', 'BAT-2026-001')
                ->where('unit.notes', 'First batch')
            );
    }

    public function test_manager_can_create_an_individual_unit(): void
    {
        $manager = $this->userWithRole('manager');
        $species = Species::factory()->create();
        $breed = Breed::factory()->for($species)->create();
        $dam = LivestockUnit::factory()->individual()->create([
            'species_id' => $species->id,
            'breed_id' => $breed->id,
        ]);

        $this->actingAs($manager)->post('/livestock-units', [
            'code' => 'COW-2026-001',
            'tracking_mode' => 'individual',
            'species_id' => $species->id,
            'breed_id' => $breed->id,
            'dam_id' => $dam->id,
            'sex' => 'female',
            'dob' => now()->subMonths(6)->toDateString(),
            'started_on' => now()->subDays(10)->toDateString(),
        ])->assertRedirect();

        $unit = LivestockUnit::query()->where('code', 'COW-2026-001')->firstOrFail();

        $this->assertSame('individual', $unit->tracking_mode->value);
        $this->assertSame('female', $unit->sex->value);
        $this->assertSame($dam->id, $unit->dam_id);
        $this->assertNotNull($unit->dob);
    }

    public function test_owner_can_create_a_pond_cycle_with_multiple_stockings(): void
    {
        $owner = $this->userWithRole('owner');
        $rui = Species::factory()->fish()->create(['name_en' => 'Rui']);
        $tilapia = Species::factory()->fish()->create(['name_en' => 'Tilapia']);
        $pond = Pond::factory()->create();

        $this->actingAs($owner)->post('/livestock-units', [
            'code' => 'PND-2026-001',
            'tracking_mode' => 'pond_cycle',
            'species_id' => null,
            'pond_id' => $pond->id,
            'started_on' => now()->toDateString(),
            'stockings' => [
                [
                    'species_id' => $rui->id,
                    'quantity' => 500,
                    'avg_weight_g' => '12.5',
                    'stocked_on' => now()->toDateString(),
                ],
                [
                    'species_id' => $tilapia->id,
                    'quantity' => 300,
                    'avg_weight_g' => '',
                    'stocked_on' => now()->toDateString(),
                ],
            ],
        ])->assertRedirect();

        $unit = LivestockUnit::query()->where('code', 'PND-2026-001')->firstOrFail();

        $this->assertSame('pond_cycle', $unit->tracking_mode->value);
        $this->assertNull($unit->species_id);
        $this->assertSame($pond->id, $unit->pond_id);
        $this->assertSame(2, UnitStocking::query()->where('livestock_unit_id', $unit->id)->count());

        $this->assertDatabaseHas('unit_stockings', [
            'livestock_unit_id' => $unit->id,
            'species_id' => $rui->id,
            'quantity' => 500,
            'avg_weight_g' => '12.50',
        ]);
        $this->assertDatabaseHas('unit_stockings', [
            'livestock_unit_id' => $unit->id,
            'species_id' => $tilapia->id,
            'quantity' => 300,
            'avg_weight_g' => null,
        ]);
    }

    public function test_pond_cycle_requires_stockings_and_other_modes_prohibit_them(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create();

        $this->actingAs($owner)->post('/livestock-units', [
            'code' => 'PND-2026-002',
            'tracking_mode' => 'pond_cycle',
            'species_id' => null,
            'started_on' => now()->toDateString(),
        ])->assertSessionHasErrors(['stockings']);

        $this->actingAs($owner)->post('/livestock-units', [
            'code' => 'BAT-2026-002',
            'tracking_mode' => 'batch',
            'species_id' => $species->id,
            'started_on' => now()->toDateString(),
            'stockings' => [[
                'species_id' => $species->id,
                'quantity' => 10,
                'stocked_on' => now()->toDateString(),
            ]],
        ])->assertSessionHasErrors(['stockings']);
    }

    public function test_unit_creation_validates_all_fields(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->create(['category' => 'fish']);
        $cattle = Species::factory()->create(['category' => 'cattle']);
        $breed = Breed::factory()->for($cattle)->create();

        $this->actingAs($owner)->post('/livestock-units', [
            'code' => str_repeat('a', 31),
            'tracking_mode' => 'herd',
            'species_id' => null,
            'breed_id' => $breed->id,
            'tag_no' => str_repeat('t', 41),
            'sex' => 'unknown',
            'dob' => now()->addDay()->toDateString(),
            'started_on' => now()->addDay()->toDateString(),
            'notes' => str_repeat('n', 2001),
        ])->assertSessionHasErrors([
            'code',
            'tracking_mode',
            'species_id',
            'tag_no',
            'sex',
            'dob',
            'started_on',
            'notes',
        ]);

        $this->actingAs($owner)->post('/livestock-units', [
            'code' => 'BAT-2026-003',
            'tracking_mode' => 'batch',
            'species_id' => $fish->id,
            'breed_id' => $breed->id,
            'started_on' => now()->toDateString(),
        ])->assertSessionHasErrors(['breed_id']);
    }

    public function test_index_filters_by_sector_status_and_species(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->fish()->create();
        $poultry = Species::factory()->create(['category' => 'poultry', 'tracking_mode' => 'batch']);

        $fishUnit = LivestockUnit::factory()->create([
            'code' => 'FISH-ONLY-001',
            'species_id' => $fish->id,
            'status' => 'running',
        ]);
        $poultryUnit = LivestockUnit::factory()->create([
            'code' => 'POULTRY-ONLY-001',
            'species_id' => $poultry->id,
            'status' => 'sold_out',
        ]);

        $this->actingAs($owner)
            ->get('/livestock-units?sector=fish')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Index')
                ->has('records.data', 1)
                ->where('records.data.0.code', $fishUnit->code)
            );

        $this->actingAs($owner)
            ->get('/livestock-units?status=sold_out')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Index')
                ->has('records.data', 1)
                ->where('records.data.0.code', $poultryUnit->code)
            );

        $this->actingAs($owner)
            ->get('/livestock-units?species_id='.$fish->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Index')
                ->has('records.data', 1)
                ->where('records.data.0.code', $fishUnit->code)
            );
    }
}
