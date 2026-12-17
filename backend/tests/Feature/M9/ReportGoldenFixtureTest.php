<?php

namespace Tests\Feature\M9;

use App\Enums\BaseUnit;
use App\Enums\ExpenseCategory;
use App\Enums\ItemType;
use App\Enums\ProductKind;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Enums\TreatmentKind;
use App\Enums\UnitEventType;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\Species;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Services\Reports\FarmReportService;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\SectorReportService;
use App\Services\Reports\SharedExpenseAllocator;
use App\Services\Reports\UnitReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ReportGoldenFixtureTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_shared_cost_spread_and_unit_profit_are_exact_to_the_paisa(): void
    {
        $owner = $this->userWithRole('owner');
        $poultry = Species::factory()->create([
            'category' => SpeciesCategory::Poultry->value,
        ]);

        $unitA = LivestockUnit::factory()->create([
            'code' => 'LU-A',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
            'closed_on' => '2026-12-15',
            'status' => 'sold_out',
        ]);
        $unitB = LivestockUnit::factory()->create([
            'code' => 'LU-B',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
            'closed_on' => null,
            'status' => 'running',
        ]);

        // 1,000.00 shared expense allocated 100% to poultry in December 2026.
        // Active days: A = 15 (Dec 1-15), B = 31 (Dec 1-31), total = 46.
        // A = 1000 * 15 / 46 = 326.0869... -> 326.09; B = remainder 673.91.
        $sharedExpense = Expense::factory()->shared()->create([
            'category' => ExpenseCategory::Electricity->value,
            'expense_date' => '2026-12-15',
            'amount' => '1000.00',
            'description' => 'Shared poultry electricity',
            'livestock_unit_id' => null,
        ]);
        ExpenseAllocation::factory()->create([
            'expense_id' => $sharedExpense->id,
            'sector' => SpeciesCategory::Poultry->value,
            'percent' => '100.00',
            'amount' => '1000.00',
        ]);

        UnitEvent::factory()->create([
            'livestock_unit_id' => $unitA->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-01',
            'quantity' => '100.000',
            'amount' => '1000.00',
            'transport_cost' => '100.00',
        ]);

        $feedItem = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Layer Feed',
        ]);
        Feeding::factory()->create([
            'livestock_unit_id' => $unitA->id,
            'item_id' => $feedItem->id,
            'fed_on' => '2026-12-05',
            'quantity' => '50.000',
            'unit_cost' => '11.0000',
            'total_cost' => '550.00',
        ]);

        $medicine = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Vet Medicine',
        ]);
        Treatment::factory()->create([
            'livestock_unit_id' => $unitA->id,
            'item_id' => $medicine->id,
            'kind' => TreatmentKind::Treatment->value,
            'given_on' => '2026-12-06',
            'quantity' => '5.000',
            'unit_cost' => '10.0000',
            'total_cost' => '50.00',
        ]);

        Expense::factory()->create([
            'expense_date' => '2026-12-07',
            'amount' => '100.00',
            'description' => 'Direct repair',
            'livestock_unit_id' => $unitA->id,
            'is_shared' => false,
        ]);

        $product = Product::factory()->create([
            'name_bn' => 'ডিম',
            'name_en' => 'Egg',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Piece->value,
            'unit_options' => null,
            'default_price' => '10.00',
        ]);
        $sale = Sale::create([
            'invoice_no' => 'INV-202612-0001',
            'customer_id' => null,
            'sold_on' => '2026-12-16',
            'subtotal' => '3000.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '3000.00',
            'paid_total' => '3000.00',
            'due_amount' => '0.00',
            'status' => 'completed',
        ]);
        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'entered_unit' => 'piece',
            'entered_qty' => '300.000',
            'base_qty' => '300.000',
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '3000.00',
            'net_total' => '3000.00',
            'livestock_unit_id' => null,
        ]);
        SaleItemAllocation::create([
            'sale_item_id' => $saleItem->id,
            'livestock_unit_id' => $unitA->id,
            'product_lot_id' => null,
            'quantity' => '300.000',
            'revenue' => '3000.00',
        ]);

        $report = app(UnitReportService::class)->report(new ReportFilters());

        $this->assertSame('1000.00', $report['shared']['total_shared']);
        $this->assertSame('1000.00', $report['shared']['allocated']);
        $this->assertSame('0.00', $report['shared']['unallocated']);
        $this->assertSame('326.09', $report['shared']['by_unit'][$unitA->id]);
        $this->assertSame('673.91', $report['shared']['by_unit'][$unitB->id]);

        $rows = collect($report['rows'])->keyBy('code');

        $a = $rows['LU-A'];
        $this->assertTrue($a['is_final']);
        $this->assertSame('3000.00', $a['revenue']);
        $this->assertSame('1000.00', $a['purchase']);
        $this->assertSame('100.00', $a['transport']);
        $this->assertSame('550.00', $a['feeding']);
        $this->assertSame('50.00', $a['treatment']);
        $this->assertSame('100.00', $a['direct']);
        $this->assertSame('326.09', $a['shared']);
        // 1000 + 100 + 550 + 50 + 100 + 326.09 = 2126.09.
        $this->assertSame('2126.09', $a['total_cost']);
        // 3000.00 - 2126.09 = 873.91.
        $this->assertSame('873.91', $a['profit']);
        $this->assertFalse($a['is_loss']);
        $this->assertNull($a['invested_so_far']);
        $this->assertNull($a['revenue_so_far']);

        $b = $rows['LU-B'];
        $this->assertFalse($b['is_final']);
        $this->assertSame('0.00', $b['revenue']);
        $this->assertSame('673.91', $b['shared']);
        $this->assertSame('673.91', $b['total_cost']);
        $this->assertNull($b['profit']);
        $this->assertFalse($b['is_loss']);
        $this->assertSame('673.91', $b['invested_so_far']);
        $this->assertSame('0.00', $b['revenue_so_far']);

        // Totals only include realized profit from final units; running unit is
        // investment, never a loss.
        $this->assertSame('3000.00', $report['totals']['revenue']);
        $this->assertSame('2800.00', $report['totals']['total_cost']);
        $this->assertSame('873.91', $report['totals']['profit']);
        $this->assertSame('673.91', $report['totals']['invested']);
        $this->assertSame('0.00', $report['totals']['revenue_so_far']);

        $sectorReport = app(SectorReportService::class)->report(new ReportFilters());
        $this->assertCount(1, $sectorReport['groups']);
        $this->assertSame(SpeciesCategory::Poultry->value, $sectorReport['groups'][0]['value']);
        $this->assertCount(2, $sectorReport['groups'][0]['rows']);
        $this->assertSame('873.91', $sectorReport['groups'][0]['totals']['profit']);

        $this->actingAs($owner)->get(route('reports.units'))
            ->assertOk()
            ->assertSee('Invested so far')
            ->assertSee('Revenue so far')
            ->assertSee('326.09')
            ->assertSee('673.91')
            ->assertSee('873.91');
    }

    public function test_shared_spread_rounds_half_up_and_last_unit_absorbs_remainder(): void
    {
        $poultry = Species::factory()->create([
            'category' => SpeciesCategory::Poultry->value,
        ]);

        $units = [];

        foreach (['LU-1', 'LU-2', 'LU-3'] as $code) {
            $units[] = LivestockUnit::factory()->create([
                'code' => $code,
                'species_id' => $poultry->id,
                'started_on' => '2026-12-01',
                'closed_on' => '2026-12-30',
                'status' => 'closed',
            ]);
        }

        $expense = Expense::factory()->shared()->create([
            'expense_date' => '2026-12-10',
            'amount' => '100.00',
            'description' => 'Shared feed transport',
        ]);
        ExpenseAllocation::factory()->create([
            'expense_id' => $expense->id,
            'sector' => SpeciesCategory::Poultry->value,
            'percent' => '100.00',
            'amount' => '100.00',
        ]);

        $shared = app(SharedExpenseAllocator::class)->allocate();

        $this->assertSame('33.33', $shared['by_unit'][$units[0]->id]);
        $this->assertSame('33.33', $shared['by_unit'][$units[1]->id]);
        $this->assertSame('33.34', $shared['by_unit'][$units[2]->id]);
        $this->assertSame('100.00', $shared['allocated']);
        $this->assertSame('0.00', $shared['unallocated']);
    }

    public function test_farm_report_includes_unallocated_shared_cost_in_total_and_profit(): void
    {
        $poultry = Species::factory()->create([
            'category' => SpeciesCategory::Poultry->value,
        ]);
        $unit = LivestockUnit::factory()->create([
            'code' => 'LU-FARM',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
            'status' => 'running',
        ]);

        $expense = Expense::factory()->shared()->create([
            'expense_date' => '2026-12-10',
            'amount' => '100.00',
            'description' => 'Partly unallocated expense',
        ]);
        ExpenseAllocation::factory()->create([
            'expense_id' => $expense->id,
            'sector' => SpeciesCategory::Poultry->value,
            'percent' => '60.00',
            'amount' => '60.00',
        ]);

        $report = app(FarmReportService::class)->report(new ReportFilters());

        $this->assertSame('100.00', $report['summary']['total_shared']);
        $this->assertSame('60.00', $report['summary']['shared']);
        $this->assertSame('40.00', $report['summary']['unallocated']);
        // Unit cost 60.00 + unallocated 40.00 = farm total 100.00.
        $this->assertSame('100.00', $report['summary']['total_cost']);
        $this->assertSame('60.00', $report['summary']['investment']);
        // Running-only farm has no realized profit; unallocated reduces it.
        $this->assertSame('-40.00', $report['summary']['profit']);
        $this->assertTrue($report['summary']['is_loss']);
        $this->assertSame('60.00', $report['shared']['by_unit'][$unit->id]);
    }
}
