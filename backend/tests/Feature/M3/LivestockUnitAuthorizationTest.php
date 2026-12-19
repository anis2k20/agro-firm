<?php

namespace Tests\Feature\M3;

use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\Species;
use App\Models\UnitEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class LivestockUnitAuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_and_manager_can_manage_units_while_cashier_and_worker_can_only_view(): void
    {
        $unit = LivestockUnit::factory()->create();

        foreach (['owner', 'manager'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/livestock-units')->assertOk();
            $this->actingAs($user)->get('/livestock-units/create')->assertOk();
            $this->actingAs($user)->get(route('livestock-units.show', $unit))->assertOk();
        }

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/livestock-units')->assertOk();
            $this->actingAs($user)->get(route('livestock-units.show', $unit))->assertOk();
            $this->actingAs($user)->get('/livestock-units/create')->assertForbidden();
            $this->actingAs($user)->post('/livestock-units', [])->assertForbidden();
            $this->actingAs($user)->post(route('livestock-units.close', $unit), ['confirm' => '1'])->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $unit = LivestockUnit::factory()->create();

        $this->get('/livestock-units')->assertRedirect(route('login'));
        $this->get('/livestock-units/create')->assertRedirect(route('login'));
        $this->get(route('livestock-units.show', $unit))->assertRedirect(route('login'));
        $this->post(route('livestock-units.events.store', $unit), [])->assertRedirect(route('login'));
        $this->post(route('livestock-units.close', $unit), [])->assertRedirect(route('login'));
    }

    public function test_missing_unit_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get('/livestock-units/999999')->assertNotFound();
        $this->actingAs($owner)->post('/livestock-units/999999/events', [])->assertNotFound();
        $this->actingAs($owner)->post('/livestock-units/999999/close', [])->assertNotFound();
    }

    public function test_sidebar_and_dashboard_show_livestock_links_for_view_roles(): void
    {
        foreach (['owner', 'cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->get('/dashboard')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Dashboard/Index')
                    ->where('moduleLinks', fn ($links): bool => collect($links)->pluck('href')->contains(route('livestock-units.index')))
                );
        }
    }

    public function test_worker_and_cashier_never_receive_cost_data_on_unit_page(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();

        UnitEvent::factory()->for($unit, 'livestockUnit')->create([
            'type' => UnitEventType::Purchase->value,
            'quantity' => '10.000',
            'amount' => '4321.00',
            'transport_cost' => '987.00',
        ]);

        $this->actingAs($owner)
            ->get(route('livestock-units.show', $unit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->where('can.see_costs', true)
                ->where('costs.purchase', '4321.00')
                ->where('costs.transport', '987.00')
                ->where('events.0.amount', '4321.00')
                ->where('events.0.transport_cost', '987.00')
            );

        foreach (['worker', 'cashier'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->get(route('livestock-units.show', $unit))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('LivestockUnits/Show')
                    ->where('can.see_costs', false)
                    ->missing('costs')
                    ->missing('events.0.amount')
                    ->missing('events.0.transport_cost')
                    ->missing('events.0.supplier_name')
                    ->where('options.suppliers', [])
                )
                ->assertDontSee('4321.00')
                ->assertDontSee('987.00');
        }
    }

    public function test_livestock_index_and_show_pages_render_with_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create(['tracking_mode' => 'batch']);
        $unit = LivestockUnit::factory()->create(['species_id' => $species->id]);

        $this->actingAs($owner)
            ->get('/livestock-units?sector=invalid&status=invalid&species_id=abc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Index')
                ->where('filters', ['sector' => '', 'status' => '', 'species_id' => null])
                ->has('records.data', 1)
                ->where('records.data.0.code', $unit->code)
            );
    }
}
