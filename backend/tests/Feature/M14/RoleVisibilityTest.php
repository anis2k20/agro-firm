<?php

namespace Tests\Feature\M14;

use App\Enums\UnitEventType;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\DemoMonthSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        $this->seed(DemoMonthSeeder::class);
    }

    public function test_worker_pages_show_operational_data_without_cost_or_profit(): void
    {
        $worker = $this->seededUser('worker@example.com');
        $poultry = LivestockUnit::query()->where('code', 'DEMO-POU-01')->firstOrFail();

        $pages = [
            route('dashboard'),
            route('species.index'),
            route('breeds.index'),
            route('sheds.index'),
            route('ponds.index'),
            route('suppliers.index'),
            route('items.index'),
            route('products.index'),
            route('livestock-units.index'),
            route('livestock-units.show', $poultry),
            route('stock.index'),
            route('feedings.index'),
            route('treatments.index'),
            route('vaccine-schedules.index'),
            route('productions.index', ['date' => 'all']),
            route('water-logs.index'),
        ];

        foreach ($pages as $url) {
            $this->assertNoCostOrProfitLeak(
                $this->actingAs($worker)->get($url)->assertOk(),
                $url,
            );
        }

        $dashboardResponse = $this->actingAs($worker)->get(route('dashboard'))->assertOk();
        $this->assertNoCostOrProfitLeak($dashboardResponse, route('dashboard'));
        $dashboardResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('canSeeMoney', false)
            ->where('dashboard.include_money', false)
            ->missing('dashboard.cards.today_sales')
            ->missing('dashboard.cards.today_collections')
            ->missing('dashboard.cards.total_due')
            ->missing('dashboard.cards.today_expenses')
            ->missing('dashboard.charts.monthly_income_expense')
            ->missing('dashboard.charts.profit_by_sector')
            ->missing('dashboard.charts.expense_categories')
            ->has('dashboard.charts.production_trend')
        );
        $dashboardResponse->assertDontSee('today_sales')
            ->assertDontSee('total_due')
            ->assertDontSee('profit_by_sector')
            ->assertDontSee('monthly_income_expense')
            ->assertDontSee('expense_categories');

        $stockResponse = $this->actingAs($worker)->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Layer Feed')
            ->assertSee('255.000');
        $this->assertNoCostOrProfitLeak($stockResponse, route('stock.index'));
        $this->assertFalse($stockResponse->viewData('canSeeCosts'));
        $snapshots = $stockResponse->viewData('snapshots');
        $this->assertNotEmpty($snapshots);
        foreach ($snapshots as $snapshot) {
            $this->assertArrayNotHasKey('average_cost', $snapshot);
        }

        $feedingsResponse = $this->actingAs($worker)->get(route('feedings.index'))
            ->assertOk()
            ->assertSee('Demo morning feed - poultry')
            ->assertSee('15.000');
        $this->assertNoCostOrProfitLeak($feedingsResponse, route('feedings.index'));
        $this->assertFalse($feedingsResponse->viewData('canSeeCosts'));
        $feedings = $feedingsResponse->viewData('feedings');
        $this->assertCount(3, $feedings);
        foreach ($feedings as $feeding) {
            $attributes = $feeding->getAttributes();
            $this->assertArrayNotHasKey('unit_cost', $attributes);
            $this->assertArrayNotHasKey('total_cost', $attributes);
        }

        $treatmentsResponse = $this->actingAs($worker)->get(route('treatments.index'))
            ->assertOk()
            ->assertSee('Demo Newcastle booster');
        $this->assertNoCostOrProfitLeak($treatmentsResponse, route('treatments.index'));
        $this->assertFalse($treatmentsResponse->viewData('canSeeCosts'));
        $treatments = $treatmentsResponse->viewData('treatments');
        $this->assertCount(2, $treatments);
        foreach ($treatments as $treatment) {
            $attributes = $treatment->getAttributes();
            $this->assertArrayNotHasKey('unit_cost', $attributes);
            $this->assertArrayNotHasKey('total_cost', $attributes);
        }

        $unitResponse = $this->actingAs($worker)->get(route('livestock-units.show', $poultry))
            ->assertOk()
            ->assertSee('Demo month layer flock')
            ->assertSee('118.000')
            ->assertDontSee(__('admin.livestock.fields.amount'));
        $this->assertNoCostOrProfitLeak($unitResponse, route('livestock-units.show', $poultry));
        $this->assertFalse($unitResponse->viewData('canSeeCosts'));
        $this->assertNull($unitResponse->viewData('unitCostSummary'));
        $this->assertSame([], $unitResponse->viewData('supplierOptions'));
        /** @var LivestockUnit $unit */
        $unit = $unitResponse->viewData('unit');
        $this->assertNotEmpty($unit->events);
        foreach ($unit->events as $event) {
            $attributes = $event->getAttributes();
            $this->assertArrayNotHasKey('amount', $attributes);
            $this->assertArrayNotHasKey('transport_cost', $attributes);
            $this->assertArrayNotHasKey('supplier_id', $attributes);
            $this->assertFalse($event->relationLoaded('supplier'));
        }
        foreach ($unitResponse->viewData('feedings') as $feeding) {
            $attributes = $feeding->getAttributes();
            $this->assertArrayNotHasKey('unit_cost', $attributes);
            $this->assertArrayNotHasKey('total_cost', $attributes);
        }
        foreach ($unitResponse->viewData('treatments') as $treatment) {
            $attributes = $treatment->getAttributes();
            $this->assertArrayNotHasKey('unit_cost', $attributes);
            $this->assertArrayNotHasKey('total_cost', $attributes);
        }
    }

    public function test_cashier_pages_show_sales_data_without_cost_or_profit(): void
    {
        $cashier = $this->seededUser('cashier@example.com');
        $poultry = LivestockUnit::query()->where('code', 'DEMO-POU-01')->firstOrFail();
        $customer = Customer::query()->where('phone', '01711000001')->firstOrFail();
        $sale = Sale::query()->orderByDesc('id')->firstOrFail();

        $pages = [
            route('dashboard'),
            route('species.index'),
            route('breeds.index'),
            route('sheds.index'),
            route('ponds.index'),
            route('suppliers.index'),
            route('items.index'),
            route('products.index'),
            route('livestock-units.index'),
            route('livestock-units.show', $poultry),
            route('stock.index'),
            route('customers.index'),
            route('customers.show', $customer),
            route('customers.create'),
            route('customers.edit', $customer),
            route('sales.index'),
            route('sales.show', $sale),
            route('sales.create'),
            route('sales.print', $sale),
            route('sales.print', ['sale' => $sale, 'format' => 'thermal']),
        ];

        foreach ($pages as $url) {
            $this->assertNoCostOrProfitLeak(
                $this->actingAs($cashier)->get($url)->assertOk(),
                $url,
            );
        }

        $dashboardResponse = $this->actingAs($cashier)->get(route('dashboard'))->assertOk();
        $this->assertNoCostOrProfitLeak($dashboardResponse, route('dashboard'));
        $dashboardResponse->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Index')
            ->where('canSeeMoney', false)
            ->where('dashboard.include_money', false)
            ->missing('dashboard.cards.today_sales')
            ->missing('dashboard.cards.today_collections')
            ->missing('dashboard.cards.total_due')
            ->missing('dashboard.cards.today_expenses')
            ->missing('dashboard.charts.monthly_income_expense')
            ->missing('dashboard.charts.profit_by_sector')
            ->missing('dashboard.charts.expense_categories')
        );

        $stockResponse = $this->actingAs($cashier)->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Layer Feed')
            ->assertSee('255.000');
        $this->assertNoCostOrProfitLeak($stockResponse, route('stock.index'));
        $this->assertFalse($stockResponse->viewData('canSeeCosts'));
        foreach ($stockResponse->viewData('snapshots') as $snapshot) {
            $this->assertArrayNotHasKey('average_cost', $snapshot);
        }

        $unitResponse = $this->actingAs($cashier)->get(route('livestock-units.show', $poultry))
            ->assertOk()
            ->assertSee('118.000')
            ->assertDontSee(__('admin.livestock.fields.amount'));
        $this->assertNoCostOrProfitLeak($unitResponse, route('livestock-units.show', $poultry));
        $this->assertFalse($unitResponse->viewData('canSeeCosts'));
        $this->assertNull($unitResponse->viewData('unitCostSummary'));
        $this->assertFalse($unitResponse->viewData('canSeeFeedings'));
        $this->assertFalse($unitResponse->viewData('canSeeTreatments'));
        /** @var LivestockUnit $unit */
        $unit = $unitResponse->viewData('unit');
        foreach ($unit->events as $event) {
            $attributes = $event->getAttributes();
            $this->assertArrayNotHasKey('amount', $attributes);
            $this->assertArrayNotHasKey('transport_cost', $attributes);
            $this->assertArrayNotHasKey('supplier_id', $attributes);
            $this->assertFalse($event->relationLoaded('supplier'));
        }
        $this->assertCount(0, $unitResponse->viewData('feedings'));
        $this->assertCount(0, $unitResponse->viewData('treatments'));

        $customerResponse = $this->actingAs($cashier)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Rahman Poultry House')
            ->assertSee('300.00');
        $this->assertNoCostOrProfitLeak($customerResponse, route('customers.show', $customer));
        $customerResponse->assertDontSee(__('admin.customers.fields.credit_limit'))
            ->assertDontSee('5000.00');
        foreach ([
            route('customers.create'),
            route('customers.edit', $customer),
        ] as $url) {
            $this->actingAs($cashier)->get($url)
                ->assertOk()
                ->assertDontSee(__('admin.customers.fields.credit_limit'))
                ->assertDontSee('5000.00');
        }

        $saleResponse = $this->actingAs($cashier)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->invoice_no);
        $this->assertNoCostOrProfitLeak($saleResponse, route('sales.show', $sale));
        /** @var Sale $shownSale */
        $shownSale = $saleResponse->viewData('sale');
        foreach ($shownSale->items as $item) {
            $attributes = $item->getAttributes();
            $this->assertArrayNotHasKey('unit_cost', $attributes);
            $this->assertArrayNotHasKey('total_cost', $attributes);
            foreach ($item->allocations as $allocation) {
                $allocationAttributes = $allocation->getAttributes();
                $this->assertArrayNotHasKey('unit_cost', $allocationAttributes);
                $this->assertArrayNotHasKey('total_cost', $allocationAttributes);
            }
        }

        $saleCreateResponse = $this->actingAs($cashier)->get(route('sales.create'))->assertOk();
        $this->assertNoCostOrProfitLeak($saleCreateResponse, route('sales.create'));
        foreach ($saleCreateResponse->viewData('productData') as $product) {
            foreach (array_keys($product) as $key) {
                $this->assertStringNotContainsString('cost', (string) $key);
            }
        }

        $this->actingAs($cashier)->get(route('sales.receipt.pdf', $sale))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_worker_and_cashier_cannot_access_reports_or_export_workbooks(): void
    {
        $reportPages = [
            route('reports.units'),
            route('reports.sectors'),
            route('reports.farm'),
            route('reports.usage'),
            route('reports.fcr'),
            route('reports.mortality'),
            route('reports.dues'),
            route('reports.sales'),
            route('reports.stock'),
        ];

        $exportTypes = [
            'units', 'sectors', 'farm', 'usage', 'fcr', 'mortality', 'dues', 'sales', 'stock',
        ];

        foreach (['worker@example.com', 'cashier@example.com'] as $email) {
            $user = $this->seededUser($email);

            foreach ($reportPages as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }

            foreach ($exportTypes as $type) {
                $this->actingAs($user)
                    ->get(route('reports.export', ['type' => $type]))
                    ->assertForbidden();
            }
        }
    }

    public function test_worker_and_cashier_cannot_access_restricted_admin_modules_or_actions(): void
    {
        $worker = $this->seededUser('worker@example.com');
        $cashier = $this->seededUser('cashier@example.com');
        $customer = Customer::query()->where('phone', '01711000001')->firstOrFail();
        $sale = Sale::query()->orderByDesc('id')->firstOrFail();

        $commonRoutes = [
            route('users.index'),
            route('users.create'),
            route('settings.edit'),
            route('activity-log.index'),
            route('purchases.index'),
            route('purchases.create'),
            route('expenses.index'),
            route('expenses.create'),
            route('vouchers.index'),
            route('vouchers.create'),
        ];

        foreach ([$worker, $cashier] as $user) {
            foreach ($commonRoutes as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }

            $this->actingAs($user)->post(route('users.store'), [])->assertForbidden();
            $this->actingAs($user)->put(route('settings.update'), [])->assertForbidden();
            $this->actingAs($user)->post(route('purchases.store'), [])->assertForbidden();
            $this->actingAs($user)->post(route('expenses.store'), [])->assertForbidden();
            $this->actingAs($user)->post(route('vouchers.store'), [])->assertForbidden();
            $this->actingAs($user)->post(route('sales.cancel', $sale), [
                'cancel_reason' => 'Not allowed',
            ])->assertForbidden();
            $this->actingAs($user)->post(route('sales.returns.store', $sale), [])->assertForbidden();
            $this->actingAs($user)->get(route('sales.returns.create', $sale))->assertForbidden();
        }

        foreach ([
            route('customers.index'),
            route('customers.show', $customer),
            route('customers.create'),
            route('sales.index'),
            route('sales.show', $sale),
            route('sales.create'),
        ] as $url) {
            $this->actingAs($worker)->get($url)->assertForbidden();
        }
        $this->actingAs($worker)->post(route('customers.collect-due', $customer), [
            'amount' => '10.00',
            'method' => 'cash',
        ])->assertForbidden();
        $this->actingAs($worker)->post(route('sales.store'), [])->assertForbidden();

        foreach ([
            route('feedings.index'),
            route('treatments.index'),
            route('vaccine-schedules.index'),
            route('productions.index'),
            route('water-logs.index'),
        ] as $url) {
            $this->actingAs($cashier)->get($url)->assertForbidden();
        }
        $this->actingAs($cashier)->post(route('feedings.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('treatments.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('productions.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('water-logs.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '10.00',
            'entry_date' => now()->toDateString(),
            'note' => 'Not allowed',
        ])->assertForbidden();
    }

    public function test_owner_still_sees_cost_and_profit_data(): void
    {
        $owner = $this->seededUser('owner@example.com');
        $poultry = LivestockUnit::query()->where('code', 'DEMO-POU-01')->firstOrFail();

        $dashboard = $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('canSeeMoney', true)
                ->where('dashboard.include_money', true)
                ->has('dashboard.cards.today_sales')
                ->has('dashboard.cards.today_collections')
                ->has('dashboard.cards.total_due')
                ->has('dashboard.cards.today_expenses')
                ->has('dashboard.charts.monthly_income_expense')
                ->has('dashboard.charts.profit_by_sector')
                ->has('dashboard.charts.expense_categories')
                ->where('labels.cards.today_sales', __('admin.dashboard.cards.today_sales'))
                ->where('labels.charts.monthly_income_expense', __('admin.dashboard.charts.monthly_income_expense'))
                ->where('labels.charts.profit_by_sector', __('admin.dashboard.charts.profit_by_sector'))
            );

        $stock = $this->actingAs($owner)->get(route('stock.index'))
            ->assertOk()
            ->assertSee(__('admin.stock.fields.average_cost'))
            ->assertSee('52.9167');
        $this->assertTrue($stock->viewData('canSeeCosts'));
        $snapshots = $stock->viewData('snapshots');
        $feedItem = collect($snapshots)->first(fn (array $snapshot): bool => isset($snapshot['average_cost']) && $snapshot['average_cost'] === '52.9167');
        $this->assertNotNull($feedItem);

        $feedings = $this->actingAs($owner)->get(route('feedings.index'))
            ->assertOk()
            ->assertSee(__('admin.feedings.fields.unit_cost'))
            ->assertSee(__('admin.feedings.fields.total_cost'))
            ->assertSee('793.75');
        foreach ($feedings->viewData('feedings') as $feeding) {
            $this->assertArrayHasKey('unit_cost', $feeding->getAttributes());
            $this->assertArrayHasKey('total_cost', $feeding->getAttributes());
        }

        $treatments = $this->actingAs($owner)->get(route('treatments.index'))
            ->assertOk()
            ->assertSee(__('admin.treatments.fields.unit_cost'))
            ->assertSee(__('admin.treatments.fields.total_cost'))
            ->assertSee('36.50');
        foreach ($treatments->viewData('treatments') as $treatment) {
            $this->assertArrayHasKey('unit_cost', $treatment->getAttributes());
            $this->assertArrayHasKey('total_cost', $treatment->getAttributes());
        }

        $unitResponse = $this->actingAs($owner)->get(route('livestock-units.show', $poultry))
            ->assertOk()
            ->assertSee(__('admin.livestock.fields.amount'))
            ->assertSee(__('admin.livestock.fields.transport_cost'))
            ->assertSee(__('admin.costs.title'))
            ->assertSee(__('admin.costs.fields.total'))
            ->assertSee('18000.00');
        $this->assertTrue($unitResponse->viewData('canSeeCosts'));
        $this->assertNotNull($unitResponse->viewData('unitCostSummary'));
        $this->assertNotEmpty($unitResponse->viewData('supplierOptions'));
        /** @var LivestockUnit $unit */
        $unit = $unitResponse->viewData('unit');
        $purchaseEvent = $unit->events->firstWhere('type', UnitEventType::Purchase);
        $this->assertNotNull($purchaseEvent);
        $this->assertSame('18000.00', $purchaseEvent->amount);
        $this->assertSame('1200.00', $purchaseEvent->transport_cost);
        $this->assertNotNull($purchaseEvent->supplier_id);
        $this->assertTrue($purchaseEvent->relationLoaded('supplier'));

        foreach ([
            route('reports.units'),
            route('reports.sectors'),
            route('reports.farm'),
            route('reports.usage'),
            route('reports.fcr'),
            route('reports.mortality'),
            route('reports.dues'),
            route('reports.sales'),
            route('reports.stock'),
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        foreach (['usage', 'stock'] as $type) {
            $this->actingAs($owner)
                ->get(route('reports.export', ['type' => $type]))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
    }

    private function seededUser(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function assertNoCostOrProfitLeak(TestResponse $response, string $url): void
    {
        foreach ($this->forbiddenCostLabels() as $label) {
            $response->assertDontSee($label);
        }

        foreach ($this->forbiddenCostValues() as $value) {
            $response->assertDontSee($value);
        }

        $this->assertTrue($response->isOk(), "Expected 200 for {$url}");
    }

    /**
     * @return list<string>
     */
    private function forbiddenCostLabels(): array
    {
        return [
            __('admin.stock.fields.average_cost'),
            __('admin.feedings.fields.unit_cost'),
            __('admin.feedings.fields.total_cost'),
            __('admin.treatments.fields.unit_cost'),
            __('admin.treatments.fields.total_cost'),
            __('admin.livestock.fields.transport_cost'),
            __('admin.livestock.sections.costs'),
            __('admin.costs.title'),
            __('admin.costs.fields.purchase'),
            __('admin.costs.fields.transport'),
            __('admin.costs.fields.feeding'),
            __('admin.costs.fields.treatment'),
            __('admin.costs.fields.direct_expenses'),
            __('admin.costs.fields.total'),
            __('admin.dashboard.cards.today_sales'),
            __('admin.dashboard.cards.today_collections'),
            __('admin.dashboard.cards.total_due'),
            __('admin.dashboard.cards.today_expenses'),
            __('admin.dashboard.charts.monthly_income_expense'),
            __('admin.dashboard.charts.profit_by_sector'),
            __('admin.dashboard.charts.profit'),
            __('admin.dashboard.charts.expense_categories'),
        ];
    }

    /**
     * @return list<string>
     */
    private function forbiddenCostValues(): array
    {
        return [
            '52.9167',
            '18.2500',
            '2.5000',
            '793.75',
            '36.50',
            '18000.00',
            '2325.00',
            '5375.00',
            '8000.00',
            '666.70',
            '333.30',
        ];
    }
}
