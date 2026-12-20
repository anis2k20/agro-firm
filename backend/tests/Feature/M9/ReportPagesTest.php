<?php

namespace Tests\Feature\M9;

use App\Enums\ItemType;
use App\Enums\SpeciesCategory;
use App\Enums\UnitEventType;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\SaleReturn;
use App\Models\Species;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Models\UnitStocking;
use App\Services\Accounting\ItemStockService;
use App\Services\Reports\DuesReportService;
use App\Services\Reports\FcrReportService;
use App\Services\Reports\FeedMedicineUsageReportService;
use App\Services\Reports\MortalityReportService;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\SalesReportService;
use App\Services\Reports\StockReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ReportPagesTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_all_report_pages_render_empty_states(): void
    {
        $owner = $this->userWithRole('owner');

        $pages = [
            route('reports.units') => __('admin.reports.units.empty'),
            route('reports.sectors') => __('admin.reports.sectors.empty'),
            route('reports.farm') => __('admin.reports.farm.empty'),
            route('reports.usage') => __('admin.reports.usage.empty'),
            route('reports.fcr') => __('admin.reports.fcr.empty'),
            route('reports.mortality') => __('admin.reports.mortality.empty'),
            route('reports.dues') => __('admin.reports.dues.empty'),
            route('reports.sales') => __('admin.reports.sales.empty'),
            route('reports.stock') => __('admin.reports.stock.empty_items'),
        ];

        foreach ($pages as $url => $emptyText) {
            $this->actingAs($owner)->get($url)
                ->assertOk()
                ->assertSee($emptyText);
        }
    }

    public function test_report_filters_parse_valid_values_and_ignore_invalid_ones(): void
    {
        $filters = ReportFilters::fromRequest(Request::create('/reports/units', 'GET', [
            'date_from' => '2026-12-31',
            'date_to' => '2026-12-01',
            'sector' => 'fish',
            'unit_id' => '7',
            'product_id' => 'not-an-int',
            'item_type' => 'medicine',
        ]));

        $this->assertSame('2026-12-01', $filters->dateFrom);
        $this->assertSame('2026-12-31', $filters->dateTo);
        $this->assertSame(SpeciesCategory::Fish, $filters->sector);
        $this->assertSame(7, $filters->unitId);
        $this->assertNull($filters->productId);
        $this->assertSame(ItemType::Medicine, $filters->itemType);

        $invalid = ReportFilters::fromRequest(Request::create('/reports/units', 'GET', [
            'date_from' => '2026-02-30',
            'date_to' => 'bad',
            'sector' => 'aliens',
            'unit_id' => '-3',
            'product_id' => '0',
            'item_type' => 'rocket',
        ]));

        $this->assertNull($invalid->dateFrom);
        $this->assertNull($invalid->dateTo);
        $this->assertNull($invalid->sector);
        $this->assertNull($invalid->unitId);
        $this->assertNull($invalid->productId);
        $this->assertNull($invalid->itemType);
    }

    public function test_sector_and_unit_filters_limit_unit_sector_and_farm_reports(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->create(['category' => SpeciesCategory::Fish->value]);
        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $fishUnit = LivestockUnit::factory()->create([
            'code' => 'FISH-FILTER',
            'species_id' => $fish->id,
            'started_on' => '2026-12-01',
            'status' => 'closed',
            'closed_on' => '2026-12-10',
        ]);
        $poultryUnit = LivestockUnit::factory()->create([
            'code' => 'POULTRY-FILTER',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
            'status' => 'running',
        ]);
        $feed = Item::factory()->create(['type' => ItemType::Feed->value]);

        Feeding::factory()->create([
            'livestock_unit_id' => $fishUnit->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-05',
            'quantity' => '1.000',
            'total_cost' => '111.11',
        ]);
        Feeding::factory()->create([
            'livestock_unit_id' => $poultryUnit->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-20',
            'quantity' => '1.000',
            'total_cost' => '222.22',
        ]);

        $this->actingAs($owner)->get(route('reports.units', ['sector' => 'fish']))
            ->assertOk()
            ->assertSee('111.11')
            ->assertDontSee('222.22');

        $this->actingAs($owner)->get(route('reports.units', ['unit_id' => $poultryUnit->id]))
            ->assertOk()
            ->assertSee('222.22')
            ->assertDontSee('111.11');

        $this->actingAs($owner)->get(route('reports.units', ['sector' => 'goat']))
            ->assertOk()
            ->assertSee(__('admin.reports.units.empty'));

        $this->actingAs($owner)->get(route('reports.sectors', ['sector' => 'fish']))
            ->assertOk()
            ->assertSee('111.11')
            ->assertDontSee('222.22');

        $this->actingAs($owner)->get(route('reports.farm', ['unit_id' => $fishUnit->id]))
            ->assertOk()
            ->assertSee('111.11')
            ->assertDontSee('222.22');
    }

    public function test_usage_filters_by_item_type_sector_and_unit(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->create(['category' => SpeciesCategory::Fish->value]);
        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $fishUnit = LivestockUnit::factory()->create([
            'code' => 'USAGE-FISH',
            'species_id' => $fish->id,
            'started_on' => '2026-12-01',
        ]);
        $poultryUnit = LivestockUnit::factory()->create([
            'code' => 'USAGE-POULTRY',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
        ]);
        $feed = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Layer Feed Unique',
        ]);
        $medicine = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Vet Med Unique',
        ]);

        Feeding::factory()->create([
            'livestock_unit_id' => $fishUnit->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-05',
            'quantity' => '5.000',
            'total_cost' => '333.33',
        ]);
        Treatment::factory()->create([
            'livestock_unit_id' => $poultryUnit->id,
            'item_id' => $medicine->id,
            'given_on' => '2026-12-06',
            'quantity' => '2.000',
            'total_cost' => '444.44',
        ]);

        $this->actingAs($owner)->get(route('reports.usage', ['item_type' => 'feed']))
            ->assertOk()
            ->assertSee('Layer Feed Unique')
            ->assertDontSee('Vet Med Unique');

        $this->actingAs($owner)->get(route('reports.usage', ['item_type' => 'medicine']))
            ->assertOk()
            ->assertSee('Vet Med Unique')
            ->assertDontSee('Layer Feed Unique');

        $this->actingAs($owner)->get(route('reports.usage', ['sector' => 'fish']))
            ->assertOk()
            ->assertSee('Layer Feed Unique')
            ->assertDontSee('Vet Med Unique');

        $this->actingAs($owner)->get(route('reports.usage', ['unit_id' => $poultryUnit->id]))
            ->assertOk()
            ->assertSee('Vet Med Unique')
            ->assertDontSee('Layer Feed Unique');
    }

    public function test_usage_report_aggregates_quantities_and_omits_costs_when_disabled(): void
    {
        $unit = LivestockUnit::factory()->create();
        $feed = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Aggregated Feed',
        ]);
        $medicine = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Aggregated Medicine',
        ]);

        Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-05',
            'quantity' => '2.500',
            'total_cost' => '10.00',
        ]);
        Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-06',
            'quantity' => '1.250',
            'total_cost' => '5.00',
        ]);
        Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'given_on' => '2026-12-07',
            'quantity' => '4.000',
            'total_cost' => '20.00',
        ]);

        $service = app(FeedMedicineUsageReportService::class);
        $withCosts = $service->report(new ReportFilters, true);
        $rows = collect($withCosts['rows'])->keyBy('name');

        $this->assertSame('3.750', $rows['Aggregated Feed']['quantity']);
        $this->assertSame('15.00', $rows['Aggregated Feed']['total_cost']);
        $this->assertSame('4.000', $rows['Aggregated Medicine']['quantity']);
        $this->assertSame('20.00', $rows['Aggregated Medicine']['total_cost']);
        $this->assertSame('7.750', $withCosts['totals']['quantity']);
        $this->assertSame('35.00', $withCosts['totals']['total_cost']);

        $withoutCosts = $service->report(new ReportFilters, false);

        foreach ($withoutCosts['rows'] as $row) {
            $this->assertArrayNotHasKey('total_cost', $row);
        }

        $this->assertArrayNotHasKey('total_cost', $withoutCosts['totals']);
        $this->assertSame('7.750', $withoutCosts['totals']['quantity']);
    }

    public function test_mortality_report_computes_rate_from_initial_purchased_born_and_deaths(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create([
            'code' => 'MORT-1',
            'started_on' => '2026-12-01',
        ]);

        UnitStocking::factory()->create([
            'livestock_unit_id' => $unit->id,
            'species_id' => $unit->species_id,
            'quantity' => 100,
            'avg_weight_g' => 100,
            'stocked_on' => '2026-12-01',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-02',
            'quantity' => '20.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Birth->value,
            'occurred_on' => '2026-12-03',
            'quantity' => '5.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-04',
            'quantity' => '25.000',
        ]);

        $report = app(MortalityReportService::class)->report(new ReportFilters(dateTo: '2026-12-31'));

        $this->assertCount(1, $report['rows']);
        $row = $report['rows'][0];
        $this->assertSame('100.000', $row['initial']);
        $this->assertSame('20.000', $row['purchased']);
        $this->assertSame('5.000', $row['born']);
        $this->assertSame('25.000', $row['deaths']);
        $this->assertSame('125.000', $row['denominator']);
        $this->assertSame('20.00', $row['rate']);
        $this->assertSame('20.00', $report['totals']['rate']);

        $this->actingAs($owner)->get(route('reports.mortality'))
            ->assertOk()
            ->assertSee('MORT-1')
            ->assertSee('20.00%');
    }

    public function test_fcr_report_computes_gain_and_fcr_and_shows_dash_when_weight_missing(): void
    {
        $owner = $this->userWithRole('owner');
        $feed = Item::factory()->create(['type' => ItemType::Feed->value]);

        $complete = LivestockUnit::factory()->create([
            'code' => 'FCR-OK',
            'started_on' => '2026-12-01',
        ]);
        UnitStocking::factory()->create([
            'livestock_unit_id' => $complete->id,
            'species_id' => $complete->species_id,
            'quantity' => 100,
            'avg_weight_g' => 100,
            'stocked_on' => '2026-12-01',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $complete->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-01',
            'quantity' => '100.000',
            'weight_kg' => null,
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $complete->id,
            'type' => UnitEventType::Weight->value,
            'occurred_on' => '2026-12-20',
            'quantity' => null,
            'weight_kg' => '1.000',
        ]);
        Feeding::factory()->create([
            'livestock_unit_id' => $complete->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-10',
            'quantity' => '80.000',
            'total_cost' => '0.00',
        ]);

        $missing = LivestockUnit::factory()->create([
            'code' => 'FCR-NO-WEIGHT',
            'started_on' => '2026-12-01',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $missing->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-01',
            'quantity' => '50.000',
            'weight_kg' => null,
        ]);
        Feeding::factory()->create([
            'livestock_unit_id' => $missing->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-10',
            'quantity' => '10.000',
            'total_cost' => '0.00',
        ]);

        $report = app(FcrReportService::class)->report(new ReportFilters);
        $rows = collect($report['rows'])->keyBy('code');

        $ok = $rows['FCR-OK'];
        // Initial = 100 head * 100 g / 1000 = 10.000 kg.
        $this->assertSame('10.000', $ok['initial_biomass']);
        $this->assertSame('100.000', $ok['alive_qty']);
        // Estimated biomass = 100 alive * 1.000 kg latest weight = 100.000 kg.
        $this->assertSame('100.000', $ok['estimated_biomass']);
        // Gain = (0 sold + 100 estimated) - 10 initial = 90.000 kg.
        $this->assertSame('90.000', $ok['gain']);
        // FCR = 80 / 90 = 0.888... -> 0.89.
        $this->assertSame('0.89', $ok['fcr']);

        $noWeight = $rows['FCR-NO-WEIGHT'];
        $this->assertNull($noWeight['initial_biomass']);
        $this->assertNull($noWeight['gain']);
        $this->assertNull($noWeight['fcr']);
        $this->assertNull($report['totals']['fcr']);

        $this->actingAs($owner)->get(route('reports.fcr'))
            ->assertOk()
            ->assertSee('FCR-OK')
            ->assertSee('FCR-NO-WEIGHT')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Fcr')
                ->where('report.rows', function ($rows): bool {
                    $rows = collect($rows)->keyBy('code');

                    return $rows['FCR-OK']['fcr'] === '0.89'
                        && $rows['FCR-OK']['gain'] === '90.000'
                        && $rows['FCR-NO-WEIGHT']['initial_biomass'] === null
                        && $rows['FCR-NO-WEIGHT']['estimated_biomass'] === null
                        && $rows['FCR-NO-WEIGHT']['gain'] === null
                        && $rows['FCR-NO-WEIGHT']['fcr'] === null;
                })
                ->where('report.totals.fcr', null));
    }

    public function test_dues_report_uses_ledger_as_of_date_period_activity_and_open_invoices(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Due Customer',
        ]);
        $settled = Customer::factory()->create(['name' => 'Settled Customer']);

        Sale::create([
            'invoice_no' => 'INV-202612-0201',
            'customer_id' => $customer->id,
            'sold_on' => '2026-12-10',
            'subtotal' => '250.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '250.00',
            'paid_total' => '50.00',
            'due_amount' => '200.00',
            'status' => 'completed',
        ]);

        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-10',
            'debit' => '250.00',
            'credit' => '0.00',
            'balance_after' => '250.00',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-12',
            'debit' => '0.00',
            'credit' => '50.00',
            'balance_after' => '200.00',
        ]);
        CustomerLedger::create([
            'customer_id' => $settled->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-10',
            'debit' => '100.00',
            'credit' => '0.00',
            'balance_after' => '100.00',
        ]);
        CustomerLedger::create([
            'customer_id' => $settled->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-11',
            'debit' => '0.00',
            'credit' => '100.00',
            'balance_after' => '0.00',
        ]);

        $service = app(DuesReportService::class);

        $asOf = $service->report(new ReportFilters(dateTo: '2026-12-11'), true);
        $this->assertCount(1, $asOf['rows']);
        $this->assertSame('Due Customer', $asOf['rows'][0]['name']);
        $this->assertSame('250.00', $asOf['rows'][0]['current_due']);
        $this->assertSame(1, $asOf['rows'][0]['open_invoices']);
        $this->assertSame('5000.00', $asOf['rows'][0]['credit_limit']);
        $this->assertSame('250.00', $asOf['totals']['total_due']);

        $period = $service->report(
            new ReportFilters(dateFrom: '2026-12-11', dateTo: '2026-12-15'),
            false,
        );
        $this->assertCount(1, $period['rows']);
        $row = $period['rows'][0];
        $this->assertSame('200.00', $row['current_due']);
        $this->assertSame('0.00', $row['period_debit']);
        $this->assertSame('50.00', $row['period_credit']);
        $this->assertArrayNotHasKey('credit_limit', $row);
        $this->assertFalse($period['include_credit_limit']);
        $this->assertTrue($period['has_activity']);
        $this->assertSame('200.00', $period['totals']['total_due']);
        $this->assertSame('0.00', $period['totals']['period_debit']);
        $this->assertSame('50.00', $period['totals']['period_credit']);
        $this->assertSame(1, $period['totals']['open_invoices']);

        $this->actingAs($owner)->get(route('reports.dues', [
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-15',
        ]))
            ->assertOk()
            ->assertSee('Due Customer')
            ->assertSee('200.00')
            ->assertSee('50.00')
            ->assertDontSee('Settled Customer');
    }

    public function test_sales_report_includes_cancelled_rows_excludes_them_from_totals_and_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->create(['category' => SpeciesCategory::Fish->value]);
        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $fishUnit = LivestockUnit::factory()->create([
            'code' => 'SALES-FISH',
            'species_id' => $fish->id,
            'started_on' => '2026-12-01',
        ]);
        $poultryUnit = LivestockUnit::factory()->create([
            'code' => 'SALES-POULTRY',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
        ]);
        $egg = Product::factory()->create([
            'name_en' => 'Sales Egg',
            'name_bn' => 'Sales Egg',
        ]);
        $milk = Product::factory()->create([
            'name_en' => 'Sales Milk',
            'name_bn' => 'Sales Milk',
        ]);

        $completed = Sale::create([
            'invoice_no' => 'INV-202612-0101',
            'customer_id' => null,
            'sold_on' => '2026-12-15',
            'subtotal' => '1000.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '1000.00',
            'paid_total' => '400.00',
            'due_amount' => '600.00',
            'status' => 'completed',
        ]);
        $completedItem = SaleItem::create([
            'sale_id' => $completed->id,
            'product_id' => $egg->id,
            'entered_unit' => 'piece',
            'entered_qty' => '100.000',
            'base_qty' => '100.000',
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '1000.00',
            'net_total' => '1000.00',
            'livestock_unit_id' => null,
        ]);
        SaleItemAllocation::create([
            'sale_item_id' => $completedItem->id,
            'livestock_unit_id' => $fishUnit->id,
            'product_lot_id' => null,
            'quantity' => '100.000',
            'revenue' => '1000.00',
        ]);
        Payment::create([
            'sale_id' => $completed->id,
            'customer_id' => null,
            'type' => 'sale_payment',
            'method' => 'cash',
            'amount' => '400.00',
            'paid_on' => '2026-12-15',
        ]);
        SaleReturn::create([
            'return_no' => 'RET-202612-0001',
            'sale_id' => $completed->id,
            'returned_on' => '2026-12-16',
            'reason' => 'Damaged eggs',
            'refund_method' => 'adjust_due',
            'total' => '100.00',
        ]);

        $cancelled = Sale::create([
            'invoice_no' => 'INV-202612-0102',
            'customer_id' => null,
            'sold_on' => '2026-12-15',
            'subtotal' => '500.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '500.00',
            'paid_total' => '0.00',
            'due_amount' => '500.00',
            'status' => 'cancelled',
        ]);
        SaleItem::create([
            'sale_id' => $cancelled->id,
            'product_id' => $egg->id,
            'entered_unit' => 'piece',
            'entered_qty' => '50.000',
            'base_qty' => '50.000',
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '500.00',
            'net_total' => '500.00',
            'livestock_unit_id' => $poultryUnit->id,
        ]);

        $milkSale = Sale::create([
            'invoice_no' => 'INV-202612-0103',
            'customer_id' => null,
            'sold_on' => '2026-12-16',
            'subtotal' => '300.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '300.00',
            'paid_total' => '300.00',
            'due_amount' => '0.00',
            'status' => 'completed',
        ]);
        SaleItem::create([
            'sale_id' => $milkSale->id,
            'product_id' => $milk->id,
            'entered_unit' => 'liter',
            'entered_qty' => '10.000',
            'base_qty' => '10.000',
            'unit_price' => '30.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '300.00',
            'net_total' => '300.00',
            'livestock_unit_id' => $poultryUnit->id,
        ]);
        Payment::create([
            'sale_id' => $milkSale->id,
            'customer_id' => null,
            'type' => 'sale_payment',
            'method' => 'cash',
            'amount' => '300.00',
            'paid_on' => '2026-12-16',
        ]);

        $service = app(SalesReportService::class);
        $all = $service->report(new ReportFilters);
        $this->assertCount(3, $all['rows']);
        $this->assertSame(2, $all['totals']['completed_count']);
        $this->assertSame(1, $all['totals']['cancelled_count']);
        $this->assertSame('1300.00', $all['totals']['total']);
        $this->assertSame('100.00', $all['totals']['returns_total']);
        // Completed invoice due = 1000 - 400 payment - 100 adjust_due return.
        $this->assertSame('500.00', $all['totals']['current_due']);

        $byInvoice = collect($all['rows'])->keyBy('invoice_no');
        $this->assertSame('500.00', $byInvoice['INV-202612-0101']['current_due']);
        $this->assertNull($byInvoice['INV-202612-0102']['current_due']);
        $this->assertSame('0.00', $byInvoice['INV-202612-0103']['current_due']);

        $eggOnly = $service->report(new ReportFilters(productId: $egg->id));
        $this->assertCount(2, $eggOnly['rows']);
        $this->assertSame(1, $eggOnly['totals']['completed_count']);
        $this->assertSame(1, $eggOnly['totals']['cancelled_count']);
        $this->assertSame('1000.00', $eggOnly['totals']['total']);

        $fishOnly = $service->report(new ReportFilters(sector: SpeciesCategory::Fish));
        $this->assertCount(1, $fishOnly['rows']);
        $this->assertSame('INV-202612-0101', $fishOnly['rows'][0]['invoice_no']);

        $poultryOnly = $service->report(new ReportFilters(unitId: $poultryUnit->id));
        $this->assertCount(2, $poultryOnly['rows']);
        $this->assertSame(1, $poultryOnly['totals']['completed_count']);
        $this->assertSame(1, $poultryOnly['totals']['cancelled_count']);
        $this->assertSame('300.00', $poultryOnly['totals']['total']);

        $this->actingAs($owner)->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('INV-202612-0101')
            ->assertSee('INV-202612-0102')
            ->assertSee('500.00');
    }

    public function test_stock_report_snapshots_items_groups_lots_and_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $fish = Species::factory()->create(['category' => SpeciesCategory::Fish->value]);
        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $fishUnit = LivestockUnit::factory()->create([
            'code' => 'STOCK-FISH',
            'species_id' => $fish->id,
            'started_on' => '2026-12-01',
        ]);
        $poultryUnit = LivestockUnit::factory()->create([
            'code' => 'STOCK-POULTRY',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
        ]);

        $feed = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Stock Feed Unique',
            'reorder_level' => '100.000',
        ]);
        $medicine = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Stock Med Unique',
            'reorder_level' => '10.000',
        ]);

        $purchase = Purchase::factory()->create();
        $stock = app(ItemStockService::class);
        $stock->recordInflow($feed, '100.000', '25.0000', '2026-12-10', $purchase);
        $stock->recordInflow($medicine, '200.000', '9.5000', '2026-12-10', $purchase);

        $eggProduct = Product::factory()->create([
            'name_en' => 'Stock Egg Product',
            'name_bn' => 'Stock Egg Product',
        ]);
        $milkProduct = Product::factory()->create([
            'name_en' => 'Stock Milk Product',
            'name_bn' => 'Stock Milk Product',
        ]);
        ProductLot::factory()->create([
            'product_id' => $eggProduct->id,
            'livestock_unit_id' => $fishUnit->id,
            'quantity_in' => '10.000',
            'quantity_remaining' => '7.500',
        ]);
        ProductLot::factory()->create([
            'product_id' => $eggProduct->id,
            'livestock_unit_id' => $fishUnit->id,
            'quantity_in' => '2.500',
            'quantity_remaining' => '2.500',
        ]);
        ProductLot::factory()->create([
            'product_id' => $milkProduct->id,
            'livestock_unit_id' => $poultryUnit->id,
            'quantity_in' => '3.000',
            'quantity_remaining' => '3.000',
        ]);

        $service = app(StockReportService::class);
        $withCosts = $service->report(new ReportFilters, true);
        $items = collect($withCosts['items'])->keyBy('name');

        $this->assertSame('100.000', $items['Stock Feed Unique']['quantity']);
        $this->assertSame('25.0000', $items['Stock Feed Unique']['average_cost']);
        $this->assertTrue($items['Stock Feed Unique']['is_low']);
        $this->assertSame('200.000', $items['Stock Med Unique']['quantity']);
        $this->assertFalse($items['Stock Med Unique']['is_low']);
        $this->assertSame(1, $withCosts['low_stock_count']);

        $lots = collect($withCosts['product_lots'])->keyBy('name');
        $this->assertSame('10.000', $lots['Stock Egg Product']['quantity_remaining']);
        $this->assertSame('3.000', $lots['Stock Milk Product']['quantity_remaining']);

        $withoutCosts = $service->report(new ReportFilters, false);
        foreach ($withoutCosts['items'] as $item) {
            $this->assertArrayNotHasKey('average_cost', $item);
        }

        $feedOnly = $service->report(new ReportFilters(itemType: ItemType::Feed), true);
        $this->assertCount(1, $feedOnly['items']);
        $this->assertSame('Stock Feed Unique', $feedOnly['items'][0]['name']);

        $eggOnly = $service->report(new ReportFilters(productId: $eggProduct->id), true);
        $this->assertCount(1, $eggOnly['product_lots']);
        $this->assertSame('Stock Egg Product', $eggOnly['product_lots'][0]['name']);

        $fishOnly = $service->report(new ReportFilters(sector: SpeciesCategory::Fish), true);
        $this->assertCount(1, $fishOnly['product_lots']);
        $this->assertSame('Stock Egg Product', $fishOnly['product_lots'][0]['name']);

        $this->actingAs($owner)->get(route('reports.stock', ['item_type' => 'feed']))
            ->assertOk()
            ->assertSee('Stock Feed Unique')
            ->assertDontSee('Stock Med Unique')
            ->assertSee('25.0000');

        $this->actingAs($owner)->get(route('reports.stock', ['sector' => 'fish']))
            ->assertOk()
            ->assertSee('10.000')
            ->assertDontSee('3.000');
    }
}
