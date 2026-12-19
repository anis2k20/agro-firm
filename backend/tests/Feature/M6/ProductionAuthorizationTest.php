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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ProductionAuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $production = Production::factory()->create();
        ProductLot::factory()->forProduction($production)->create();

        $this->get('/productions')->assertRedirect(route('login'));
        $this->post('/productions', [])->assertRedirect(route('login'));
        $this->post('/productions/'.$production->id.'/void', [])->assertRedirect(route('login'));
    }

    public function test_cashier_cannot_reach_production_module(): void
    {
        $cashier = $this->userWithRole('cashier');
        $production = Production::factory()->create();
        ProductLot::factory()->forProduction($production)->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();

        $this->actingAs($cashier)->get('/productions')->assertForbidden();
        $this->actingAs($cashier)->post('/productions', [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '10',
        ])->assertForbidden();
        $this->actingAs($cashier)
            ->post('/productions/'.$production->id.'/void', ['void_reason' => 'not allowed'])
            ->assertForbidden();

        $this->assertSame(0, Production::query()->where('livestock_unit_id', $unit->id)->count());
        $this->assertNull($production->fresh()->voided_at);

        // The unit page is readable but shows no Productions tab for the cashier.
        $this->actingAs($cashier)
            ->get(route('livestock-units.show', $unit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->where('can.seeProductions', false)
                ->missing('productions')
                ->missing('urls.productions')
            );
    }

    public function test_worker_can_record_production_but_cannot_void(): void
    {
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();

        $this->actingAs($worker)->get('/productions')->assertOk();

        $this->actingAs($worker)->post('/productions', [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '48',
        ])->assertRedirect(route('productions.index'));

        $production = Production::query()->firstOrFail();
        $this->assertSame('48.000', $production->quantity);
        $this->assertSame($worker->id, $production->created_by);
        $this->assertSame('48.000', ProductLot::query()->firstOrFail()->quantity_remaining);

        $this->actingAs($worker)
            ->post('/productions/'.$production->id.'/void', ['void_reason' => 'not allowed'])
            ->assertForbidden();

        $this->assertNull($production->fresh()->voided_at);

        $this->actingAs($worker)
            ->get(route('livestock-units.show', $unit))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('LivestockUnits/Show')
                ->where('can.seeProductions', true)
                ->has('productions', 1)
                ->where('productions.0.quantity', '48.000')
            )
            ->assertSee('48.000');
    }

    public function test_owner_and_manager_can_void_a_production(): void
    {
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();

        foreach (['owner', 'manager'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->post('/productions', [
                'livestock_unit_id' => $unit->id,
                'product_id' => $egg->id,
                'produced_on' => now()->toDateString(),
                'quantity' => '30',
            ])->assertRedirect(route('productions.index'));

            $production = Production::query()->orderByDesc('id')->firstOrFail();

            $this->actingAs($user)
                ->post('/productions/'.$production->id.'/void', ['void_reason' => 'Mistake'])
                ->assertRedirect(route('productions.index'));

            $this->assertNotNull($production->fresh()->voided_at);
            $this->assertSame('0.000', $production->fresh()->lot?->quantity_remaining);
        }
    }

    public function test_missing_production_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->post('/productions/999999/void', ['void_reason' => 'Missing'])
            ->assertNotFound();
    }

    public function test_sidebar_links_production_by_permission(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');
        $cashier = $this->userWithRole('cashier');

        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('auth.permissions', fn ($permissions): bool => collect($permissions)->contains('productions.view'))
        );
        $this->actingAs($worker)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('auth.permissions', fn ($permissions): bool => collect($permissions)->contains('productions.view'))
        );
        $this->actingAs($cashier)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('auth.permissions', fn ($permissions): bool => ! collect($permissions)->contains('productions.view'))
        );
    }

    private function lotProduct(): Product
    {
        return Product::factory()->create([
            'name_en' => 'Egg',
            'name_bn' => 'ডিম',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Piece->value,
            'is_active' => true,
        ]);
    }
}
