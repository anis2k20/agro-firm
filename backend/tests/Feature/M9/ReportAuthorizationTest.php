<?php

namespace Tests\Feature\M9;

use App\Enums\ItemType;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Purchase;
use App\Models\Treatment;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ReportAuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    /**
     * @return list<string>
     */
    private function profitRoutes(): array
    {
        return [
            route('reports.units'),
            route('reports.sectors'),
            route('reports.farm'),
            route('reports.fcr'),
            route('reports.dues'),
            route('reports.sales'),
        ];
    }

    /**
     * @return list<string>
     */
    private function operationalRoutes(): array
    {
        return [
            route('reports.usage'),
            route('reports.mortality'),
            route('reports.stock'),
        ];
    }

    public function test_guests_are_redirected_to_login_from_all_report_pages(): void
    {
        foreach (array_merge($this->profitRoutes(), $this->operationalRoutes()) as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_worker_and_cashier_cannot_access_report_pages(): void
    {
        foreach (['worker', 'cashier'] as $role) {
            $user = $this->userWithRole($role);

            foreach (array_merge($this->profitRoutes(), $this->operationalRoutes()) as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_owner_and_manager_can_access_every_report_page(): void
    {
        foreach (['owner', 'manager'] as $role) {
            $user = $this->userWithRole($role);

            foreach (array_merge($this->profitRoutes(), $this->operationalRoutes()) as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }

    public function test_operational_only_role_can_access_operational_reports_but_not_profit_reports(): void
    {
        $ops = $this->userWithRole('worker');
        $ops->givePermissionTo('reports.operational');

        foreach ($this->operationalRoutes() as $url) {
            $this->actingAs($ops)->get($url)->assertOk();
        }

        foreach ($this->profitRoutes() as $url) {
            $this->actingAs($ops)->get($url)->assertForbidden();
        }
    }

    public function test_usage_and_stock_hide_costs_without_reports_profit(): void
    {
        $owner = $this->userWithRole('owner');
        $ops = $this->userWithRole('worker');
        $ops->givePermissionTo('reports.operational');

        $unit = LivestockUnit::factory()->create();
        $item = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Secret Cost Feed',
            'reorder_level' => '10.000',
        ]);
        $purchase = Purchase::factory()->create();
        app(ItemStockService::class)->recordInflow(
            $item,
            '100.000',
            '432.1000',
            '2026-12-10',
            $purchase,
        );

        Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'fed_on' => '2026-12-11',
            'quantity' => '2.000',
            'unit_cost' => '493.8250',
            'total_cost' => '987.65',
        ]);

        $medicine = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Hidden Medicine',
            'reorder_level' => '0.000',
        ]);
        Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'given_on' => '2026-12-12',
            'quantity' => '1.000',
            'total_cost' => '55.55',
        ]);

        // Owner sees cost columns and values.
        $this->actingAs($owner)->get(route('reports.usage'))
            ->assertOk()
            ->assertSee('Secret Cost Feed')
            ->assertSee(__('admin.reports.usage.fields.total_cost'))
            ->assertSee('987.65')
            ->assertSee('55.55');

        $this->actingAs($owner)->get(route('reports.stock'))
            ->assertOk()
            ->assertSee('Secret Cost Feed')
            ->assertSee(__('admin.reports.stock.fields.average_cost'))
            ->assertSee('432.1000');

        // Operational-only viewer gets quantities but no cost keys or columns.
        $this->actingAs($ops)->get(route('reports.usage'))
            ->assertOk()
            ->assertSee('Secret Cost Feed')
            ->assertSee('2.000')
            ->assertDontSee(__('admin.reports.usage.fields.total_cost'))
            ->assertDontSee('987.65')
            ->assertDontSee('55.55');

        $this->actingAs($ops)->get(route('reports.stock'))
            ->assertOk()
            ->assertSee('Secret Cost Feed')
            ->assertSee('100.000')
            ->assertDontSee(__('admin.reports.stock.fields.average_cost'))
            ->assertDontSee('432.1000');
    }

    public function test_dues_hides_credit_limit_without_customers_credit_limit_permission(): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');

        $customer = Customer::factory()->withCreditLimit('7777.77')->create([
            'name' => 'Credit Customer',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-16',
            'debit' => '100.00',
            'credit' => '0.00',
            'balance_after' => '100.00',
            'note' => 'Sale due',
        ]);

        $this->actingAs($manager)->get(route('reports.dues'))
            ->assertOk()
            ->assertSee('Credit Customer')
            ->assertSee('100.00')
            ->assertDontSee(__('admin.reports.dues.fields.credit_limit'))
            ->assertDontSee('7777.77');

        $this->actingAs($owner)->get(route('reports.dues'))
            ->assertOk()
            ->assertSee('Credit Customer')
            ->assertSee('100.00')
            ->assertSee(__('admin.reports.dues.fields.credit_limit'))
            ->assertSee('7777.77');
    }
}
