<?php

namespace Tests\Feature\M14;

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
        $stockResponse->assertInertia(fn (Assert $page) => $page
            ->component('Stock/Index')
            ->where('can.see_costs', false)
            ->missing('labels.average_cost')
            ->where('records.data', fn ($rows): bool => collect($rows)->isNotEmpty()
                && collect($rows)->every(fn (array $row): bool => ! array_key_exists('average_cost', $row)))
        );

        $feedingsResponse = $this->actingAs($worker)->get(route('feedings.index'))
            ->assertOk()
            ->assertSee('Demo morning feed - poultry')
            ->assertSee('15.000');
        $this->assertNoCostOrProfitLeak($feedingsResponse, route('feedings.index'));
        $feedingsResponse->assertInertia(fn (Assert $page) => $page
            ->component('Feedings/Index')
            ->where('can.see_costs', false)
            ->missing('labels.unit_cost')
            ->missing('labels.total_cost')
            ->has('records.data', 3)
            ->where('records.data', fn ($rows): bool => collect($rows)->every(fn (array $row): bool => ! array_key_exists('unit_cost', $row)
                && ! array_key_exists('total_cost', $row)))
        );

        $treatmentsResponse = $this->actingAs($worker)->get(route('treatments.index'))
            ->assertOk()
            ->assertSee('Demo Newcastle booster');
        $this->assertNoCostOrProfitLeak($treatmentsResponse, route('treatments.index'));
        $treatmentsResponse->assertInertia(fn (Assert $page) => $page
            ->component('Treatments/Index')
            ->where('can.see_costs', false)
            ->missing('labels.unit_cost')
            ->missing('labels.total_cost')
            ->has('records.data', 2)
            ->where('records.data', fn ($rows): bool => collect($rows)->every(fn (array $row): bool => ! array_key_exists('unit_cost', $row)
                && ! array_key_exists('total_cost', $row)))
        );

        $unitResponse = $this->actingAs($worker)->get(route('livestock-units.show', $poultry))
            ->assertOk()
            ->assertSee('Demo month layer flock')
            ->assertSee('118.000')
            ->assertDontSee(__('admin.livestock.fields.amount'));
        $this->assertNoCostOrProfitLeak($unitResponse, route('livestock-units.show', $poultry));
        $unitResponse->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.see_costs', false)
            ->missing('costs')
            ->where('options.suppliers', [])
            ->where('events', fn ($events): bool => collect($events)->isNotEmpty()
                && collect($events)->every(fn (array $event): bool => ! array_key_exists('amount', $event)
                    && ! array_key_exists('transport_cost', $event)
                    && ! array_key_exists('supplier_name', $event)))
            ->where('feedings', fn ($feedings): bool => collect($feedings)->every(fn (array $feeding): bool => ! array_key_exists('unit_cost', $feeding)
                && ! array_key_exists('total_cost', $feeding)))
            ->where('treatments', fn ($treatments): bool => collect($treatments)->every(fn (array $treatment): bool => ! array_key_exists('unit_cost', $treatment)
                && ! array_key_exists('total_cost', $treatment)))
        );
        $unitResponse->assertDontSee('18000.00')->assertDontSee('793.75');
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
        $stockResponse->assertInertia(fn (Assert $page) => $page
            ->component('Stock/Index')
            ->where('can.see_costs', false)
            ->missing('labels.average_cost')
            ->where('records.data', fn ($rows): bool => collect($rows)->isNotEmpty()
                && collect($rows)->every(fn (array $row): bool => ! array_key_exists('average_cost', $row)))
        );

        $unitResponse = $this->actingAs($cashier)->get(route('livestock-units.show', $poultry))
            ->assertOk()
            ->assertSee('118.000')
            ->assertDontSee(__('admin.livestock.fields.amount'));
        $this->assertNoCostOrProfitLeak($unitResponse, route('livestock-units.show', $poultry));
        $unitResponse->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.see_costs', false)
            ->where('can.seeFeedings', false)
            ->where('can.seeTreatments', false)
            ->missing('costs')
            ->missing('feedings')
            ->missing('treatments')
            ->missing('events.0.amount')
            ->missing('events.0.transport_cost')
            ->missing('events.0.supplier_name')
            ->where('options.suppliers', [])
        );
        $unitResponse->assertDontSee('18000.00')->assertDontSee('793.75');

        $customerResponse = $this->actingAs($cashier)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Rahman Poultry House')
            ->assertSee('300.00');
        $this->assertNoCostOrProfitLeak($customerResponse, route('customers.show', $customer));
        $customerResponse->assertDontSee(__('admin.customers.fields.credit_limit'))
            ->assertDontSee('5000.00')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('can.manage', true)
                ->where('can.manage_portal_account', false)
                ->where('can.collect_due', true)
                ->where('can.issue_voucher', false)
                ->where('can.adjust_ledger', false)
                ->where('can.view_vouchers', false)
                ->missing('customer.credit_limit')
                ->missing('labels.credit_limit')
                ->missing('portal')
                ->missing('urls.adjust_ledger')
                ->where('sales', fn ($sales): bool => collect($sales)->isNotEmpty()
                    && collect($sales)->every(fn (array $sale): bool => isset($sale['show_url'])))
                ->where('vouchers', fn ($vouchers): bool => collect($vouchers)->every(
                    fn (array $voucher): bool => ! array_key_exists('show_url', $voucher)
                )));
        foreach ([
            route('customers.create'),
            route('customers.edit', $customer),
        ] as $url) {
            $this->actingAs($cashier)->get($url)
                ->assertOk()
                ->assertDontSee(__('admin.customers.fields.credit_limit'))
                ->assertDontSee('5000.00')
                ->assertInertia(fn (Assert $page) => $page
                    ->where('canSetCreditLimit', false)
                    ->missing('record.credit_limit')
                    ->missing('labels.credit_limit')
                    ->missing('labels.credit_limit_hint'));
        }

        $saleResponse = $this->actingAs($cashier)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->invoice_no);
        $this->assertNoCostOrProfitLeak($saleResponse, route('sales.show', $sale));
        $saleResponse->assertInertia(fn (Assert $page) => $page
            ->component('Sales/Show')
            ->where('sale.items', function ($items): bool {
                $items = collect($items)->map(fn ($item): array => is_array($item) ? $item : $item->toArray());

                return $items->isNotEmpty() && $items->every(function (array $item): bool {
                    foreach ($item['allocations'] as $allocation) {
                        $allocation = is_array($allocation) ? $allocation : $allocation->toArray();

                        if (array_key_exists('unit_cost', $allocation)
                            || array_key_exists('total_cost', $allocation)) {
                            return false;
                        }
                    }

                    return ! array_key_exists('unit_cost', $item)
                        && ! array_key_exists('total_cost', $item);
                });
            })
            ->missing('sale.unit_cost')
            ->missing('sale.total_cost'));

        $saleCreateResponse = $this->actingAs($cashier)->get(route('sales.create'))->assertOk();
        $this->assertNoCostOrProfitLeak($saleCreateResponse, route('sales.create'));
        $saleCreateResponse->assertInertia(fn (Assert $page) => $page
            ->component('Sales/Create')
            ->where('products', function ($products): bool {
                $products = collect($products)->map(fn ($product): array => is_array($product) ? $product : $product->toArray());

                return $products->isNotEmpty()
                    && $products->every(fn (array $product): bool => collect(array_keys($product))
                        ->every(fn ($key): bool => ! str_contains((string) $key, 'cost')));
            }));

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
            ->assertSee('52.9167');
        $stock->assertInertia(fn (Assert $page) => $page
            ->component('Stock/Index')
            ->where('can.see_costs', true)
            ->where('labels.average_cost', __('admin.stock.fields.average_cost'))
            ->where('records.data', fn ($rows): bool => collect($rows)->contains(
                fn (array $row): bool => ($row['average_cost'] ?? null) === '52.9167'
            ))
        );

        $feedings = $this->actingAs($owner)->get(route('feedings.index'))
            ->assertOk()
            ->assertSee('793.75');
        $feedings->assertInertia(fn (Assert $page) => $page
            ->component('Feedings/Index')
            ->where('can.see_costs', true)
            ->where('labels.unit_cost', __('admin.feedings.fields.unit_cost'))
            ->where('labels.total_cost', __('admin.feedings.fields.total_cost'))
            ->where('records.data', fn ($rows): bool => collect($rows)->isNotEmpty()
                && collect($rows)->every(fn (array $row): bool => array_key_exists('unit_cost', $row)
                    && array_key_exists('total_cost', $row))
                && collect($rows)->contains(fn (array $row): bool => ($row['total_cost'] ?? null) === '793.75'))
        );

        $treatments = $this->actingAs($owner)->get(route('treatments.index'))
            ->assertOk()
            ->assertSee('36.50');
        $treatments->assertInertia(fn (Assert $page) => $page
            ->component('Treatments/Index')
            ->where('can.see_costs', true)
            ->where('labels.unit_cost', __('admin.treatments.fields.unit_cost'))
            ->where('labels.total_cost', __('admin.treatments.fields.total_cost'))
            ->where('records.data', fn ($rows): bool => collect($rows)->isNotEmpty()
                && collect($rows)->every(fn (array $row): bool => array_key_exists('unit_cost', $row)
                    && array_key_exists('total_cost', $row))
                && collect($rows)->contains(fn (array $row): bool => ($row['total_cost'] ?? null) === '36.50'))
        );

        $unitResponse = $this->actingAs($owner)->get(route('livestock-units.show', $poultry))
            ->assertOk()
            ->assertSee('18000.00');
        $unitResponse->assertInertia(fn (Assert $page) => $page
            ->component('LivestockUnits/Show')
            ->where('can.see_costs', true)
            ->where('labels.amount', __('admin.livestock.fields.amount'))
            ->where('labels.transport_cost', __('admin.livestock.fields.transport_cost'))
            ->where('labels.costs_title', __('admin.costs.title'))
            ->where('labels.costs_total', __('admin.costs.fields.total'))
            ->where('costs.purchase', '18000.00')
            ->where('costs.transport', '1200.00')
            ->where('options.suppliers', fn ($suppliers): bool => count($suppliers) > 0)
            ->where('events', function ($events): bool {
                $purchaseEvent = collect($events)->firstWhere('type', 'purchase');

                return $purchaseEvent !== null
                    && $purchaseEvent['amount'] === '18000.00'
                    && $purchaseEvent['transport_cost'] === '1200.00'
                    && $purchaseEvent['supplier_name'] !== null;
            })
        );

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
