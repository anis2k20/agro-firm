<?php

namespace Tests\Feature\M5;

use App\Models\Expense;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Purchase;
use App\Models\Treatment;
use App\Models\VaccineSchedule;
use App\Models\WaterLog;
use App\Services\Accounting\ItemStockService;
use App\Services\Accounting\UnitCostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class UsageAuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $feeding = Feeding::factory()->create();
        $treatment = Treatment::factory()->create();
        $schedule = VaccineSchedule::factory()->create();
        $expense = Expense::factory()->create();
        $pond = Pond::factory()->create();

        $this->get('/feedings')->assertRedirect(route('login'));
        $this->post('/feedings', [])->assertRedirect(route('login'));
        $this->post('/feedings/'.$feeding->id.'/void', [])->assertRedirect(route('login'));
        $this->get('/treatments')->assertRedirect(route('login'));
        $this->post('/treatments', [])->assertRedirect(route('login'));
        $this->post('/treatments/'.$treatment->id.'/void', [])->assertRedirect(route('login'));
        $this->get('/vaccine-schedules')->assertRedirect(route('login'));
        $this->post('/vaccine-schedules', [])->assertRedirect(route('login'));
        $this->post('/vaccine-schedules/'.$schedule->id.'/status', [])->assertRedirect(route('login'));
        $this->get('/expenses')->assertRedirect(route('login'));
        $this->get('/expenses/create')->assertRedirect(route('login'));
        $this->post('/expenses', [])->assertRedirect(route('login'));
        $this->post('/expenses/'.$expense->id.'/void', [])->assertRedirect(route('login'));
        $this->get('/water-logs')->assertRedirect(route('login'));
        $this->post('/water-logs', ['pond_id' => $pond->id])->assertRedirect(route('login'));
    }

    public function test_worker_can_use_daily_entry_modules_except_expenses_and_voiding(): void
    {
        $worker = $this->userWithRole('worker');
        $feeding = Feeding::factory()->create();
        $treatment = Treatment::factory()->create();
        $schedule = VaccineSchedule::factory()->create();
        $expense = Expense::factory()->create();

        $this->actingAs($worker)->get('/feedings')->assertOk();
        $this->actingAs($worker)->get('/treatments')->assertOk();
        $this->actingAs($worker)->get('/vaccine-schedules')->assertOk();
        $this->actingAs($worker)->get('/water-logs')->assertOk();

        $this->actingAs($worker)->post('/feedings/'.$feeding->id.'/void', ['void_reason' => 'not allowed'])
            ->assertForbidden();
        $this->actingAs($worker)->post('/treatments/'.$treatment->id.'/void', ['void_reason' => 'not allowed'])
            ->assertForbidden();
        $this->actingAs($worker)->post('/vaccine-schedules/'.$schedule->id.'/status', ['status' => 'done'])
            ->assertRedirect(route('vaccine-schedules.index'));

        $this->assertNull($feeding->fresh()->voided_at);
        $this->assertNull($treatment->fresh()->voided_at);

        $this->actingAs($worker)->get('/expenses')->assertForbidden();
        $this->actingAs($worker)->get('/expenses/create')->assertForbidden();
        $this->actingAs($worker)->post('/expenses', [])->assertForbidden();
        $this->actingAs($worker)->post('/expenses/'.$expense->id.'/void', ['void_reason' => 'nope'])
            ->assertForbidden();
    }

    public function test_cashier_cannot_access_usage_modules_or_expenses(): void
    {
        $cashier = $this->userWithRole('cashier');
        $feeding = Feeding::factory()->create();
        $treatment = Treatment::factory()->create();
        $expense = Expense::factory()->create();
        $log = WaterLog::factory()->create();

        foreach (['/feedings', '/treatments', '/vaccine-schedules', '/expenses', '/expenses/create', '/water-logs'] as $path) {
            $this->actingAs($cashier)->get($path)->assertForbidden();
        }

        $this->actingAs($cashier)->post('/feedings', [])->assertForbidden();
        $this->actingAs($cashier)->post('/treatments', [])->assertForbidden();
        $this->actingAs($cashier)->post('/expenses', [])->assertForbidden();
        $this->actingAs($cashier)->post('/water-logs', [])->assertForbidden();
        $this->actingAs($cashier)->post('/feedings/'.$feeding->id.'/void', ['void_reason' => 'nope'])->assertForbidden();
        $this->actingAs($cashier)->post('/treatments/'.$treatment->id.'/void', ['void_reason' => 'nope'])->assertForbidden();
        $this->actingAs($cashier)->post('/expenses/'.$expense->id.'/void', ['void_reason' => 'nope'])->assertForbidden();
    }

    public function test_owner_and_manager_can_manage_expenses_and_void_rows(): void
    {
        foreach (['owner', 'manager'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/expenses')->assertOk();
            $this->actingAs($user)->get('/expenses/create')->assertOk();

            $expense = Expense::factory()->create();
            $this->actingAs($user)
                ->post('/expenses/'.$expense->id.'/void', ['void_reason' => 'Mistake'])
                ->assertRedirect(route('expenses.index'));
            $this->assertNotNull($expense->fresh()->voided_at);
        }
    }

    public function test_missing_records_return_not_found_for_void_and_status_routes(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/feedings/999999/void', ['void_reason' => 'Missing'])->assertNotFound();
        $this->actingAs($owner)->post('/treatments/999999/void', ['void_reason' => 'Missing'])->assertNotFound();
        $this->actingAs($owner)->post('/vaccine-schedules/999999/status', ['status' => 'done'])->assertNotFound();
        $this->actingAs($owner)->post('/expenses/999999/void', ['void_reason' => 'Missing'])->assertNotFound();
    }

    public function test_costs_are_hidden_from_roles_without_reports_profit(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create();
        $item = Item::factory()->create(['reorder_level' => '0.000']);
        $purchase = Purchase::factory()->create();
        app(ItemStockService::class)->recordInflow($item, '100.000', '50.0000', now()->toDateString(), $purchase);

        $this->actingAs($owner)->post('/feedings', [
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '2',
        ])->assertRedirect();

        $this->actingAs($owner)->post('/treatments', [
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'kind' => 'treatment',
            'given_on' => now()->toDateString(),
            'dose_text' => '5 ml',
            'quantity' => '1',
        ])->assertRedirect();

        // Owner sees snapshot costs, totals and Costs tab.
        $ownerFeeding = $this->actingAs($owner)->get('/feedings');
        $ownerFeeding->assertOk();
        $ownerFeeding->assertInertia(fn (Assert $page) => $page
            ->component('Feedings/Index')
            ->where('can.see_costs', true)
            ->where('labels.unit_cost', __('admin.feedings.fields.unit_cost'))
            ->where('labels.total_cost', __('admin.feedings.fields.total_cost'))
            ->where('records.data', fn ($rows): bool => collect($rows)->contains(
                fn (array $row): bool => ($row['unit_cost'] ?? null) === '50.0000'
                    && ($row['total_cost'] ?? null) === '100.00'
            ))
        );
        $ownerFeeding->assertSee('50.0000');
        $ownerFeeding->assertSee('100.00');

        $ownerTreatment = $this->actingAs($owner)->get('/treatments');
        $ownerTreatment->assertOk();
        $ownerTreatment->assertInertia(fn (Assert $page) => $page
            ->component('Treatments/Index')
            ->where('can.see_costs', true)
            ->where('labels.unit_cost', __('admin.treatments.fields.unit_cost'))
            ->where('labels.total_cost', __('admin.treatments.fields.total_cost'))
            ->where('records.data', fn ($rows): bool => collect($rows)->contains(
                fn (array $row): bool => ($row['unit_cost'] ?? null) === '50.0000'
                    && ($row['total_cost'] ?? null) === '50.00'
            ))
        );
        $ownerTreatment->assertSee('50.0000');
        $ownerTreatment->assertSee('50.00');

        $ownerUnit = $this->actingAs($owner)->get(route('livestock-units.show', $unit));
        $ownerUnit->assertOk();
        $ownerUnit->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.seeFeedings', true)
            ->where('can.seeTreatments', true)
            ->where('can.see_costs', true)
            ->has('feedings', 1)
            ->has('treatments', 1)
            ->where('costs.total', '150.00')
        );
        $ownerUnit->assertSee('150.00');

        // Worker sees the feedings/treatments lists and tabs but no cost data or Costs tab.
        $workerFeeding = $this->actingAs($worker)->get('/feedings');
        $workerFeeding->assertOk();
        $workerFeeding->assertInertia(fn (Assert $page) => $page
            ->component('Feedings/Index')
            ->where('can.see_costs', false)
            ->missing('labels.unit_cost')
            ->missing('labels.total_cost')
            ->where('records.data', fn ($rows): bool => collect($rows)->every(
                fn (array $row): bool => ! array_key_exists('unit_cost', $row)
                    && ! array_key_exists('total_cost', $row)
            ))
        );
        $workerFeeding->assertDontSee('50.0000');
        $workerFeeding->assertDontSee('100.00');
        $workerFeeding->assertDontSee(__('admin.feedings.fields.total_cost'));

        $workerTreatment = $this->actingAs($worker)->get('/treatments');
        $workerTreatment->assertOk();
        $workerTreatment->assertInertia(fn (Assert $page) => $page
            ->component('Treatments/Index')
            ->where('can.see_costs', false)
            ->missing('labels.unit_cost')
            ->missing('labels.total_cost')
            ->where('records.data', fn ($rows): bool => collect($rows)->every(
                fn (array $row): bool => ! array_key_exists('unit_cost', $row)
                    && ! array_key_exists('total_cost', $row)
            ))
        );
        $workerTreatment->assertDontSee('50.0000');
        $workerTreatment->assertDontSee(__('admin.treatments.fields.total_cost'));

        $workerUnit = $this->actingAs($worker)->get(route('livestock-units.show', $unit));
        $workerUnit->assertOk();
        $workerUnit->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.seeFeedings', true)
            ->where('can.seeTreatments', true)
            ->where('can.see_costs', false)
            ->missing('costs')
            ->missing('feedings.0.unit_cost')
            ->missing('feedings.0.total_cost')
            ->missing('treatments.0.unit_cost')
            ->missing('treatments.0.total_cost')
        );
        $workerUnit->assertDontSee('50.0000');
        $workerUnit->assertDontSee('150.00');
        $workerUnit->assertDontSee(__('admin.costs.fields.total'));
    }

    public function test_unit_show_costs_tab_sums_direct_costs_only(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $item = Item::factory()->create(['reorder_level' => '0.000']);
        $purchase = Purchase::factory()->create();
        $stock = app(ItemStockService::class);
        $stock->recordInflow($item, '100.000', '20.0000', now()->toDateString(), $purchase);

        $this->actingAs($owner)->post('/feedings', [
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '2',
        ])->assertRedirect();

        $this->actingAs($owner)->post('/treatments', [
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'kind' => 'treatment',
            'given_on' => now()->toDateString(),
            'dose_text' => '5 ml',
            'quantity' => '1',
        ])->assertRedirect();

        Expense::factory()->create([
            'livestock_unit_id' => $unit->id,
            'is_shared' => false,
            'amount' => '30.50',
        ]);
        Expense::factory()->shared()->create(['amount' => '999.00']);

        $summary = app(UnitCostService::class)->summary($unit);
        $this->assertSame('0.00', $summary['purchase']);
        $this->assertSame('0.00', $summary['transport']);
        $this->assertSame('40.00', $summary['feeding']);
        $this->assertSame('20.00', $summary['treatment']);
        $this->assertSame('30.50', $summary['direct_expenses']);
        $this->assertSame('90.50', $summary['total']);

        $response = $this->actingAs($owner)->get(route('livestock-units.show', $unit));
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('costs.total', '90.50')
        );
        $response->assertSee('90.50');
        $response->assertDontSee('999.00');
    }

    public function test_sidebar_and_dashboard_filter_daily_entry_links_by_permission(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');
        $cashier = $this->userWithRole('cashier');

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('moduleLinks', fn ($links): bool => collect($links)->pluck('href')
                    ->contains(route('feedings.index'))
                    && collect($links)->pluck('href')->contains(route('treatments.index'))
                    && collect($links)->pluck('href')->contains(route('vaccine-schedules.index'))
                    && collect($links)->pluck('href')->contains(route('expenses.index'))
                    && collect($links)->pluck('href')->contains(route('water-logs.index')))
            );

        $this->actingAs($worker)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('moduleLinks', fn ($links): bool => collect($links)->pluck('href')
                    ->contains(route('feedings.index'))
                    && collect($links)->pluck('href')->contains(route('treatments.index'))
                    && collect($links)->pluck('href')->contains(route('vaccine-schedules.index'))
                    && ! collect($links)->pluck('href')->contains(route('expenses.index'))
                    && collect($links)->pluck('href')->contains(route('water-logs.index')))
            );

        $this->actingAs($cashier)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('moduleLinks', fn ($links): bool => ! collect($links)->pluck('href')
                    ->contains(route('feedings.index'))
                    && ! collect($links)->pluck('href')->contains(route('treatments.index'))
                    && ! collect($links)->pluck('href')->contains(route('expenses.index'))
                    && ! collect($links)->pluck('href')->contains(route('water-logs.index')))
            );
    }
}
