<?php

namespace Tests\Feature\Inertia;

use App\Enums\UnitEventType;
use App\Models\Feeding;
use App\Models\LivestockUnit;
use App\Models\Production;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Models\UnitEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class LivestockUnitsInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_index_props_are_whitelisted_and_filtered(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->fish()->create();
        $poultry = Species::factory()->create(['category' => 'poultry', 'tracking_mode' => 'batch']);
        $unit = LivestockUnit::factory()->create([
            'code' => 'FISH-001',
            'species_id' => $fish->id,
        ]);
        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
            'amount' => '4321.00',
        ]);
        LivestockUnit::factory()->create([
            'code' => 'POULTRY-001',
            'species_id' => $poultry->id,
        ]);

        $response = $this->actingAs($owner)->get('/livestock-units?sector=fish');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Index')
            ->where('title', __('admin.livestock.title'))
            ->where('filters', ['sector' => 'fish', 'status' => '', 'species_id' => null])
            ->has('options.sectors')
            ->has('options.statuses')
            ->has('options.species')
            ->has('records.data', 1)
            ->where('records.data.0', function ($row) use ($unit): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['code'] === 'FISH-001'
                    && $data['quantity'] === '10.000'
                    && $data['show_url'] === route('livestock-units.show', $unit)
                    && ! array_key_exists('events', $data);
            })
            ->where('can.manage', true)
            ->where('urls.index', route('livestock-units.index'))
            ->where('urls.create', route('livestock-units.create'))
            ->where('labels.new', __('admin.livestock.new'))
            ->missing('units')
            ->missing('records.data.0.amount')
        );

        $response->assertDontSee('4321.00')->assertDontSee('POULTRY-001');
    }

    public function test_index_filters_are_validated_and_pagination_preserves_query(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->fish()->create();

        foreach (range(1, 16) as $i) {
            LivestockUnit::factory()->create([
                'code' => sprintf('FISH-%03d', $i),
                'species_id' => $fish->id,
            ]);
        }

        $this->actingAs($owner)->get('/livestock-units?sector=invalid&status=invalid&species_id=abc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Index')
                ->where('filters', ['sector' => '', 'status' => '', 'species_id' => null])
                ->where('records.total', 16)
            );

        $this->actingAs($owner)->get('/livestock-units?sector=fish')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Index')
                ->has('records.data', 15)
                ->where('records.total', 16)
                ->where('records.last_page', 2)
                ->where('records.next_page_url', fn (string $url): bool => str_contains($url, 'sector=fish')
                    && str_contains($url, 'page=2'))
            );
    }

    public function test_create_page_props_contain_options_defaults_and_labels(): void
    {
        $owner = $this->userWithRole('owner');
        Species::factory()->create();

        $this->actingAs($owner)->get(route('livestock-units.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Create')
                ->where('title', __('admin.livestock.create_title'))
                ->where('hint', __('admin.livestock.create_hint'))
                ->has('options.tracking_modes')
                ->has('options.species')
                ->has('options.breeds')
                ->has('options.sheds')
                ->has('options.ponds')
                ->has('options.dams')
                ->has('options.sexes')
                ->where('defaults.tracking_mode', 'batch')
                ->where('defaults.started_on', now()->toDateString())
                ->where('today', now()->toDateString())
                ->where('urls.store', route('livestock-units.store'))
                ->where('urls.index', route('livestock-units.index'))
                ->where('labels.code', __('admin.livestock.fields.code'))
                ->where('labels.add_stocking', __('admin.livestock.fields.add_stocking'))
                ->missing('unit')
            );
    }

    public function test_owner_show_props_include_costs_and_supplier_options(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'SHOW-OWNER-001', 'notes' => 'Owner unit']);
        $supplier = Supplier::factory()->create(['name' => 'Feed Supplier']);
        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
            'amount' => '4321.00',
            'transport_cost' => '987.00',
            'supplier_id' => $supplier->id,
        ]);
        Feeding::factory()->for($unit, 'livestockUnit')->create([
            'quantity' => '2.000',
            'unit_cost' => '50.0000',
            'total_cost' => '100.00',
        ]);
        Treatment::factory()->for($unit, 'livestockUnit')->create([
            'quantity' => '1.000',
            'unit_cost' => '50.0000',
            'total_cost' => '50.00',
        ]);
        Production::factory()->for($unit, 'livestockUnit')->create(['quantity' => '12.000']);

        $response = $this->actingAs($owner)->get(route('livestock-units.show', $unit));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('unit.id', $unit->id)
            ->where('unit.code', 'SHOW-OWNER-001')
            ->where('unit.notes', 'Owner unit')
            ->where('unit.current_quantity', '10.000')
            ->where('can', [
                'manage' => true,
                'see_costs' => true,
                'seeFeedings' => true,
                'seeTreatments' => true,
                'seeProductions' => true,
                'void' => true,
                'close' => true,
            ])
            ->where('costs', [
                'purchase' => '4321.00',
                'transport' => '987.00',
                'feeding' => '100.00',
                'treatment' => '50.00',
                'direct_expenses' => '0.00',
                'total' => '5458.00',
            ])
            ->where('events.0.amount', '4321.00')
            ->where('events.0.transport_cost', '987.00')
            ->where('events.0.supplier_name', 'Feed Supplier')
            ->where('events.0.void_url', route('livestock-units.events.void', [$unit, UnitEvent::query()->firstOrFail()]))
            ->where('feedings.0.unit_cost', '50.0000')
            ->where('feedings.0.total_cost', '100.00')
            ->where('treatments.0.unit_cost', '50.0000')
            ->where('treatments.0.total_cost', '50.00')
            ->has('productions', 1)
            ->where('options.suppliers', fn ($suppliers): bool => collect($suppliers)->contains('Feed Supplier'))
            ->where('urls.index', route('livestock-units.index'))
            ->where('urls.eventsStore', route('livestock-units.events.store', $unit))
            ->where('urls.close', route('livestock-units.close', $unit))
            ->where('labels.amount', __('admin.livestock.fields.amount'))
            ->where('labels.costs_total', __('admin.costs.fields.total'))
            ->missing('unit.events')
            ->missing('unit.species')
        );
    }

    public function test_worker_show_props_omit_all_cost_data_and_labels(): void
    {
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create(['code' => 'SHOW-WORKER-001']);
        $supplier = Supplier::factory()->create(['name' => 'Secret Supplier']);
        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
            'amount' => '4321.00',
            'transport_cost' => '987.00',
            'supplier_id' => $supplier->id,
        ]);
        Feeding::factory()->for($unit, 'livestockUnit')->create([
            'quantity' => '2.000',
            'unit_cost' => '50.0000',
            'total_cost' => '100.00',
        ]);
        Treatment::factory()->for($unit, 'livestockUnit')->create([
            'quantity' => '1.000',
            'unit_cost' => '50.0000',
            'total_cost' => '50.00',
        ]);
        Production::factory()->for($unit, 'livestockUnit')->create(['quantity' => '12.000']);

        $response = $this->actingAs($worker)->get(route('livestock-units.show', $unit));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.manage', false)
            ->where('can.see_costs', false)
            ->where('can.seeFeedings', true)
            ->where('can.seeTreatments', true)
            ->where('can.seeProductions', true)
            ->where('can.void', false)
            ->missing('costs')
            ->missing('events.0.amount')
            ->missing('events.0.transport_cost')
            ->missing('events.0.supplier_name')
            ->missing('events.0.void_url')
            ->missing('feedings.0.unit_cost')
            ->missing('feedings.0.total_cost')
            ->missing('feedings.0.void_url')
            ->missing('treatments.0.unit_cost')
            ->missing('treatments.0.total_cost')
            ->missing('treatments.0.void_url')
            ->where('options.suppliers', [])
            ->where('options.sheds', [])
            ->where('options.ponds', [])
            ->where('options.allowed_event_types', function ($types): bool {
                $data = is_array($types) ? $types : $types->toArray();

                return array_key_exists('death', $data)
                    && array_key_exists('weight', $data)
                    && ! array_key_exists('purchase', $data);
            })
            ->missing('labels.amount')
            ->missing('labels.transport_cost')
            ->missing('labels.costs')
            ->missing('labels.costs_total')
            ->missing('labels.feeding_unit_cost')
            ->missing('labels.treatment_unit_cost')
            ->missing('labels.supplier')
        );

        $response->assertDontSee('4321.00')
            ->assertDontSee('987.00')
            ->assertDontSee('50.0000')
            ->assertDontSee('Secret Supplier')
            ->assertDontSee(__('admin.livestock.fields.amount'))
            ->assertDontSee(__('admin.livestock.fields.transport_cost'))
            ->assertDontSee(__('admin.costs.fields.total'))
            ->assertDontSee(__('admin.feedings.fields.total_cost'));
    }

    public function test_cashier_show_props_omit_feedings_treatments_productions_and_costs(): void
    {
        $cashier = $this->userWithRole('cashier');
        $unit = LivestockUnit::factory()->create(['code' => 'SHOW-CASHIER-001']);
        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
            'amount' => '4321.00',
            'transport_cost' => '987.00',
        ]);
        Feeding::factory()->for($unit, 'livestockUnit')->create([
            'unit_cost' => '50.0000',
            'total_cost' => '100.00',
        ]);
        Treatment::factory()->for($unit, 'livestockUnit')->create([
            'unit_cost' => '50.0000',
            'total_cost' => '50.00',
        ]);
        Production::factory()->for($unit, 'livestockUnit')->create(['quantity' => '12.000']);

        $response = $this->actingAs($cashier)->get(route('livestock-units.show', $unit));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.see_costs', false)
            ->where('can.seeFeedings', false)
            ->where('can.seeTreatments', false)
            ->where('can.seeProductions', false)
            ->missing('costs')
            ->missing('feedings')
            ->missing('treatments')
            ->missing('productions')
            ->missing('urls.feedings')
            ->missing('urls.treatments')
            ->missing('urls.productions')
            ->missing('events.0.amount')
            ->missing('events.0.transport_cost')
            ->missing('events.0.supplier_name')
            ->missing('labels.feedings')
            ->missing('labels.treatments')
            ->missing('labels.productions')
            ->missing('labels.costs')
            ->where('options.suppliers', [])
            ->where('options.sheds', [])
            ->where('options.ponds', [])
        );

        $response->assertDontSee('4321.00')
            ->assertDontSee('987.00')
            ->assertDontSee('50.0000')
            ->assertDontSee(__('admin.livestock.fields.amount'))
            ->assertDontSee(__('admin.livestock.sections.costs'));
    }

    public function test_guests_are_redirected_and_wrong_roles_or_missing_units_are_blocked(): void
    {
        $unit = LivestockUnit::factory()->create();

        $this->get('/livestock-units')->assertRedirect(route('login'));
        $this->get('/livestock-units/create')->assertRedirect(route('login'));
        $this->get(route('livestock-units.show', $unit))->assertRedirect(route('login'));

        $cashier = $this->userWithRole('cashier');
        $worker = $this->userWithRole('worker');
        $owner = $this->userWithRole('owner');

        $this->actingAs($cashier)->get('/livestock-units/create')->assertForbidden();
        $this->actingAs($cashier)->post('/livestock-units', [])->assertForbidden();
        $this->actingAs($worker)->post('/livestock-units', [])->assertForbidden();
        $this->actingAs($cashier)->post(route('livestock-units.close', $unit), ['confirm' => '1'])->assertForbidden();
        $this->actingAs($worker)->post(route('livestock-units.events.store', $unit), [
            'type' => 'purchase',
            'occurred_on' => now()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($owner)->get('/livestock-units/999999')->assertNotFound();
        $this->actingAs($owner)->post('/livestock-units/999999/events', [])->assertNotFound();
        $this->actingAs($owner)->post('/livestock-units/999999/close', [])->assertNotFound();
    }

    public function test_validation_errors_are_shared_back_to_the_create_page_including_nested_stockings(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from(route('livestock-units.create'))
            ->post('/livestock-units', [
                'code' => '',
                'tracking_mode' => 'herd',
                'species_id' => null,
                'started_on' => now()->addDay()->toDateString(),
                'notes' => str_repeat('n', 2001),
            ])
            ->assertRedirect(route('livestock-units.create'));

        $this->actingAs($owner)->get(route('livestock-units.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Create')
                ->has('errors')
                ->has('errors.code')
                ->has('errors.tracking_mode')
                ->has('errors.species_id')
                ->has('errors.started_on')
                ->has('errors.notes')
            );

        $this->actingAs($owner)
            ->from(route('livestock-units.create'))
            ->post('/livestock-units', [
                'code' => 'PND-ERR-001',
                'tracking_mode' => 'pond_cycle',
                'species_id' => null,
                'started_on' => now()->toDateString(),
                'stockings' => [[
                    'species_id' => null,
                    'quantity' => '',
                    'stocked_on' => now()->addDay()->toDateString(),
                ]],
            ])
            ->assertRedirect(route('livestock-units.create'));

        $this->actingAs($owner)->get(route('livestock-units.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Create')
                ->has('errors')
                ->where('errors', function ($errors): bool {
                    $encoded = (string) json_encode($errors);

                    return str_contains($encoded, 'stockings.0.species_id')
                        && str_contains($encoded, 'stockings.0.quantity')
                        && str_contains($encoded, 'stockings.0.stocked_on');
                })
            );
    }

    public function test_event_void_and_close_flows_redirect_to_show_with_updated_props(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'FLOW-001']);
        $supplier = Supplier::factory()->create();

        $this->actingAs($owner)->post(route('livestock-units.events.store', $unit), [
            'type' => 'purchase',
            'occurred_on' => now()->toDateString(),
            'quantity' => '10',
            'amount' => '1000',
            'transport_cost' => '50.5',
            'supplier_id' => $supplier->id,
        ])->assertRedirect(route('livestock-units.show', $unit))
            ->assertSessionHas('status', __('admin.messages.event_recorded'));

        $event = UnitEvent::query()->where('livestock_unit_id', $unit->id)->firstOrFail();

        $this->actingAs($owner)->get(route('livestock-units.show', $unit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->has('events', 1)
                ->where('events.0.id', $event->id)
                ->where('events.0.quantity', '10.000')
                ->where('events.0.amount', '1000.00')
                ->where('events.0.voided', false)
                ->where('unit.current_quantity', '10.000')
            );

        $this->actingAs($owner)->post(route('livestock-units.events.void', [$unit, $event]), [
            'void_reason' => 'Entered twice',
        ])->assertRedirect(route('livestock-units.show', $unit))
            ->assertSessionHas('status', __('admin.messages.event_voided'));

        $this->actingAs($owner)->get(route('livestock-units.show', $unit))
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->where('events.0.voided', true)
                ->where('events.0.void_reason', 'Entered twice')
                ->missing('events.0.void_url')
                ->where('unit.current_quantity', '0.000')
            );

        $this->actingAs($owner)->post(route('livestock-units.close', $unit), [
            'confirm' => '1',
        ])->assertRedirect(route('livestock-units.show', $unit))
            ->assertSessionHas('status', __('admin.messages.unit_closed'));

        $this->actingAs($owner)->get(route('livestock-units.show', $unit))
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->where('unit.status', 'closed')
                ->where('can.close', false)
            );

        $this->actingAs($owner)->post(route('livestock-units.close', $unit), [
            'confirm' => '1',
        ])->assertSessionHasErrors(['status']);
    }
}
