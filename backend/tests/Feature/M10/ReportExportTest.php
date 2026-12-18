<?php

namespace Tests\Feature\M10;

use App\Enums\ExpenseCategory;
use App\Enums\ItemType;
use App\Enums\ProductKind;
use App\Enums\SaleStatus;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Enums\UnitEventType;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\Species;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Services\Accounting\ItemStockService;
use App\Services\Reports\DuesReportService;
use App\Services\Reports\FarmReportService;
use App\Services\Reports\FcrReportService;
use App\Services\Reports\FeedMedicineUsageReportService;
use App\Services\Reports\MortalityReportService;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\SalesReportService;
use App\Services\Reports\SectorReportService;
use App\Services\Reports\StockReportService;
use App\Services\Reports\UnitReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;
use ZipArchive;

class ReportExportTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_exports_match_on_screen_totals_for_every_report_type(): void
    {
        $owner = $this->userWithRole('owner');
        $this->seedReportFixture();

        $filters = new ReportFilters();
        $units = app(UnitReportService::class)->report($filters);
        $sectors = app(SectorReportService::class)->report($filters);
        $farm = app(FarmReportService::class)->report($filters);
        $usage = app(FeedMedicineUsageReportService::class)->report($filters, true);
        $fcr = app(FcrReportService::class)->report($filters);
        $mortality = app(MortalityReportService::class)->report($filters);
        $dues = app(DuesReportService::class)->report($filters, true);
        $sales = app(SalesReportService::class)->report($filters);
        $stock = app(StockReportService::class)->report($filters, true);

        $expected = [
            'units' => [
                $units['rows'][0]['code'],
                $units['totals']['revenue'],
                $units['totals']['total_cost'],
                $units['totals']['profit'],
            ],
            'sectors' => [
                $sectors['groups'][0]['label'],
                $sectors['groups'][0]['totals']['revenue'],
                $sectors['groups'][0]['totals']['total_cost'],
                $sectors['groups'][0]['totals']['profit'],
            ],
            'farm' => [
                $farm['summary']['revenue'],
                $farm['summary']['total_cost'],
                $farm['summary']['profit'],
                $farm['cash']['net'],
            ],
            'usage' => [
                $usage['rows'][0]['name'],
                $usage['totals']['quantity'],
                $usage['totals']['total_cost'],
            ],
            'fcr' => [
                $fcr['rows'][0]['code'],
                $fcr['totals']['feed_kg'],
                (string) $fcr['totals']['gain'],
                (string) $fcr['totals']['fcr'],
            ],
            'mortality' => [
                $mortality['rows'][0]['code'],
                $mortality['totals']['deaths'],
                $mortality['totals']['denominator'],
                (string) $mortality['totals']['rate'],
            ],
            'dues' => [
                $dues['rows'][0]['name'],
                $dues['totals']['total_due'],
                '5000.00',
            ],
            'sales' => [
                (string) $sales['totals']['completed_count'],
                (string) $sales['totals']['cancelled_count'],
                $sales['totals']['total'],
                $sales['totals']['returns_total'],
            ],
            'stock' => [
                (string) $stock['low_stock_count'],
                $stock['items'][0]['name'],
                $stock['product_lots'][0]['name'],
                $stock['product_lots'][0]['quantity_remaining'],
            ],
        ];

        foreach ($expected as $type => $values) {
            $response = $this->actingAs($owner)->get(route('reports.export', ['type' => $type]));

            $response->assertOk();
            $this->assertSame(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                $response->headers->get('Content-Type'),
            );
            $this->assertStringContainsString(
                'attachment; filename="report-'.$type.'-',
                (string) $response->headers->get('Content-Disposition'),
            );
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

            $workbook = $this->workbookValues((string) $response->getContent());

            foreach ($values as $value) {
                $this->assertContains($value, $workbook, 'Missing '.$type.' export value: '.$value);
            }

            $page = $this->actingAs($owner)->get(route('reports.'.$type));
            $page->assertOk();

            foreach ($values as $value) {
                $page->assertSee($value);
            }
        }
    }

    public function test_export_respects_normalized_date_filters_and_matches_the_filtered_report(): void
    {
        $owner = $this->userWithRole('owner');
        $this->seedReportFixture();

        $filters = new ReportFilters(dateFrom: '2026-12-01', dateTo: '2026-12-31');
        $filteredSales = app(SalesReportService::class)->report($filters);
        $this->assertSame('3000.00', $filteredSales['totals']['total']);
        $this->assertSame(1, $filteredSales['totals']['completed_count']);

        $response = $this->actingAs($owner)->get(route('reports.export', [
            'type' => 'sales',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $response->assertOk();
        $workbook = $this->workbookValues((string) $response->getContent());
        $this->assertContains('3000.00', $workbook);
        $this->assertNotContains('2000.00', $workbook);

        $this->actingAs($owner)->get(route('reports.sales', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertSee('3000.00')
            ->assertDontSee('2000.00');
    }

    public function test_export_authorization_and_unknown_type(): void
    {
        $this->seedReportFixture();

        $this->get(route('reports.export', ['type' => 'sales']))
            ->assertRedirect(route('login'));

        foreach (['worker', 'cashier'] as $role) {
            $user = $this->userWithRole($role);

            foreach (['sales', 'stock'] as $type) {
                $this->actingAs($user)->get(route('reports.export', ['type' => $type]))
                    ->assertForbidden();
            }
        }

        $ops = $this->userWithRole('worker');
        $ops->givePermissionTo('reports.operational');

        $this->actingAs($ops)->get(route('reports.export', ['type' => 'usage']))->assertOk();
        $this->actingAs($ops)->get(route('reports.export', ['type' => 'mortality']))->assertOk();
        $this->actingAs($ops)->get(route('reports.export', ['type' => 'stock']))->assertOk();
        $this->actingAs($ops)->get(route('reports.export', ['type' => 'sales']))->assertForbidden();

        $this->actingAs($ops)->get(route('reports.export', ['type' => 'nope']))->assertNotFound();
    }

    public function test_exports_hide_costs_and_credit_limits_without_permissions(): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');
        $ops = $this->userWithRole('worker');
        $ops->givePermissionTo('reports.operational');
        $this->seedReportFixture();

        $usageResponse = $this->actingAs($ops)->get(route('reports.export', ['type' => 'usage']));
        $usageResponse->assertOk();
        $usageValues = $this->workbookValues((string) $usageResponse->getContent());
        $this->assertNotContains('111.11', $usageValues);
        $this->assertNotContains('55.06', $usageValues);
        $this->assertNotContains(__('admin.reports.usage.fields.total_cost'), $usageValues);

        $ownerUsage = $this->actingAs($owner)->get(route('reports.export', ['type' => 'usage']));
        $ownerUsage->assertOk();
        $ownerUsageValues = $this->workbookValues((string) $ownerUsage->getContent());
        $this->assertContains(__('admin.reports.usage.fields.total_cost'), $ownerUsageValues);
        $this->assertContains('111.11', $ownerUsageValues);
        $this->assertContains('55.06', $ownerUsageValues);

        $stockResponse = $this->actingAs($ops)->get(route('reports.export', ['type' => 'stock']));
        $stockResponse->assertOk();
        $stockValues = $this->workbookValues((string) $stockResponse->getContent());
        $this->assertNotContains(__('admin.reports.stock.fields.average_cost'), $stockValues);
        $this->assertNotContains('333.3333', $stockValues);

        $ownerStock = $this->actingAs($owner)->get(route('reports.export', ['type' => 'stock']));
        $ownerStock->assertOk();
        $ownerStockValues = $this->workbookValues((string) $ownerStock->getContent());
        $this->assertContains(__('admin.reports.stock.fields.average_cost'), $ownerStockValues);
        $this->assertContains('333.3333', $ownerStockValues);

        $managerDues = $this->actingAs($manager)->get(route('reports.export', ['type' => 'dues']));
        $managerDues->assertOk();
        $managerDuesValues = $this->workbookValues((string) $managerDues->getContent());
        $this->assertNotContains(__('admin.reports.dues.fields.credit_limit'), $managerDuesValues);
        $this->assertNotContains('5000.00', $managerDuesValues);

        $ownerDues = $this->actingAs($owner)->get(route('reports.export', ['type' => 'dues']));
        $ownerDues->assertOk();
        $ownerDuesValues = $this->workbookValues((string) $ownerDues->getContent());
        $this->assertContains(__('admin.reports.dues.fields.credit_limit'), $ownerDuesValues);
        $this->assertContains('5000.00', $ownerDuesValues);
    }

    private function seedReportFixture(): void
    {
        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $unit = LivestockUnit::factory()->create([
            'code' => 'LU-EXPORT',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
            'closed_on' => '2026-12-15',
            'status' => 'sold_out',
        ]);

        $feedItem = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Export Feed',
            'name_bn' => 'এক্সপোর্ট ফিড',
            'unit' => 'kg',
            'reorder_level' => '25.000',
            'is_active' => true,
        ]);
        $medicineItem = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Export Medicine',
            'name_bn' => 'এক্সপোর্ট ওষুধ',
            'unit' => 'ml',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        $reference = Purchase::factory()->create();
        app(ItemStockService::class)->recordInflow($feedItem, '20.000', '333.3333', '2026-12-01', $reference);
        app(ItemStockService::class)->recordInflow($medicineItem, '100.000', '10.0000', '2026-12-01', $reference);

        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-01',
            'quantity' => '100.000',
            'amount' => '1000.00',
            'transport_cost' => '100.00',
            'weight_kg' => '10.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Birth->value,
            'occurred_on' => '2026-12-02',
            'quantity' => '10.000',
            'weight_kg' => null,
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-05',
            'quantity' => '5.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Weight->value,
            'occurred_on' => '2026-12-10',
            'quantity' => null,
            'weight_kg' => '2.000',
        ]);

        Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $feedItem->id,
            'fed_on' => '2026-12-06',
            'quantity' => '10.101',
            'unit_cost' => '11.0000',
            'total_cost' => '111.11',
        ]);
        Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicineItem->id,
            'given_on' => '2026-12-07',
            'quantity' => '5.005',
            'unit_cost' => '11.0000',
            'total_cost' => '55.06',
        ]);

        Expense::factory()->create([
            'category' => ExpenseCategory::Repair->value,
            'expense_date' => '2026-12-07',
            'amount' => '100.00',
            'livestock_unit_id' => $unit->id,
            'is_shared' => false,
        ]);
        $shared = Expense::factory()->shared()->create([
            'category' => ExpenseCategory::Electricity->value,
            'expense_date' => '2026-12-08',
            'amount' => '50.00',
        ]);
        ExpenseAllocation::factory()->create([
            'expense_id' => $shared->id,
            'sector' => SpeciesCategory::Poultry->value,
            'percent' => '100.00',
            'amount' => '50.00',
        ]);

        $product = Product::factory()->create([
            'name_en' => 'Export Egg',
            'name_bn' => 'এক্সপোর্ট ডিম',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'piece',
            'default_price' => '10.00',
            'is_active' => true,
        ]);

        $decemberSale = $this->createSaleWithAllocation('INV-EXP-001', '2026-12-16', '3000.00', $product, $unit, '300.000');
        $this->createSaleWithAllocation('INV-EXP-002', '2026-11-15', '2000.00', $product, $unit, '200.000');
        $this->createSaleWithAllocation('INV-EXP-CANCEL', '2026-12-17', '500.00', $product, $unit, '50.000', SaleStatus::Cancelled);

        ProductLot::factory()->create([
            'product_id' => $product->id,
            'livestock_unit_id' => $unit->id,
            'production_id' => null,
            'produced_on' => '2026-12-10',
            'quantity_in' => '12.000',
            'quantity_remaining' => '12.000',
        ]);

        $customer = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Export Due Customer',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-16',
            'debit' => '500.00',
            'credit' => '0.00',
            'balance_after' => '500.00',
            'note' => 'Export due',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-17',
            'debit' => '0.00',
            'credit' => '100.00',
            'balance_after' => '400.00',
            'note' => 'Export collection',
        ]);

        // Keep the December sale linked to the fixture customer so dues has an
        // open invoice to report as well.
        $decemberSale->update(['customer_id' => $customer->id]);
    }

    private function createSaleWithAllocation(
        string $invoiceNo,
        string $soldOn,
        string $total,
        Product $product,
        LivestockUnit $unit,
        string $quantity,
        SaleStatus $status = SaleStatus::Completed,
    ): Sale {
        $sale = Sale::create([
            'invoice_no' => $invoiceNo,
            'customer_id' => null,
            'sold_on' => $soldOn,
            'subtotal' => $total,
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => $total,
            'paid_total' => $status === SaleStatus::Completed ? $total : '0.00',
            'due_amount' => '0.00',
            'status' => $status->value,
        ]);

        $item = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'entered_unit' => 'piece',
            'entered_qty' => $quantity,
            'base_qty' => $quantity,
            'weight_kg' => null,
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => $total,
            'net_total' => $total,
        ]);

        SaleItemAllocation::create([
            'sale_item_id' => $item->id,
            'livestock_unit_id' => $unit->id,
            'quantity' => $quantity,
            'revenue' => $total,
        ]);

        return $sale;
    }

    /**
     * @return list<string>
     */
    private function workbookValues(string $contents): array
    {
        $path = tempnam(sys_get_temp_dir(), 'afms-xlsx-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $contents);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true, 'Could not open generated XLSX.');

        $values = [];

        $workbookXml = $zip->getFromName('xl/workbook.xml');

        if ($workbookXml !== false) {
            $workbookDocument = new \DOMDocument();
            $this->assertTrue($workbookDocument->loadXML($workbookXml));
            $workbookXpath = new \DOMXPath($workbookDocument);
            $workbookXpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            foreach ($workbookXpath->query('//m:sheet') ?: [] as $sheet) {
                if ($sheet instanceof \DOMElement) {
                    $values[] = $sheet->getAttribute('name');
                }
            }
        }

        for ($index = 1; ; $index++) {
            $xml = $zip->getFromName('xl/worksheets/sheet'.$index.'.xml');

            if ($xml === false) {
                break;
            }

            $document = new \DOMDocument();
            $this->assertTrue($document->loadXML($xml));
            $xpath = new \DOMXPath($document);
            $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            foreach ($xpath->query('//m:c') ?: [] as $cell) {
                $text = '';

                $valueNode = $xpath->query('m:v', $cell)->item(0);

                if ($valueNode !== null) {
                    $text = $valueNode->textContent;
                } else {
                    $stringNode = $xpath->query('m:is/m:t', $cell)->item(0);

                    if ($stringNode !== null) {
                        $text = $stringNode->textContent;
                    }
                }

                if ($text !== '') {
                    $values[] = $text;
                }
            }
        }

        $zip->close();
        @unlink($path);

        return $values;
    }
}
