<?php

namespace Tests\Feature\M10;

use App\Enums\ExpenseCategory;
use App\Enums\ItemType;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Enums\SaleStatus;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Enums\UnitEventType;
use App\Enums\VaccineScheduleStatus;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Expense;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Production;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\Setting;
use App\Models\Species;
use App\Models\UnitEvent;
use App\Models\VaccineSchedule;
use App\Services\Accounting\ItemStockService;
use App\Services\Reports\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_cards_and_charts_use_exact_active_amounts(): void
    {
        $owner = $this->userWithRole('owner');

        Setting::query()->updateOrCreate(
            ['key' => 'vaccine_reminder_days'],
            ['value' => '3'],
        );

        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $unit = LivestockUnit::factory()->create([
            'code' => 'LU-DASH-1',
            'species_id' => $poultry->id,
            'started_on' => '2026-10-01',
            'status' => 'sold_out',
            'closed_on' => '2026-12-10',
        ]);

        // Today's sales: 500 + 250; cancelled and yesterday excluded.
        $this->createSale('INV-D-001', '2026-12-18', '500.00');
        $this->createSale('INV-D-002', '2026-12-18', '250.00');
        $this->createSale('INV-D-CANCELLED', '2026-12-18', '999.00', SaleStatus::Cancelled);
        $this->createSale('INV-D-OLD', '2026-12-17', '400.00');
        $this->createSale('INV-D-NOV', '2026-11-15', '120.00');

        // Total due from all customer ledger entries: 300 + 50 - 100 = 250.
        $customer = Customer::factory()->create(['name' => 'Due Customer']);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-10',
            'debit' => '300.00',
            'credit' => '0.00',
            'balance_after' => '300.00',
            'note' => 'Sale due',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-12',
            'debit' => '50.00',
            'credit' => '0.00',
            'balance_after' => '350.00',
            'note' => 'Sale due 2',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-15',
            'debit' => '0.00',
            'credit' => '100.00',
            'balance_after' => '250.00',
            'note' => 'Collection',
        ]);

        // Today's collections: 120 + 80 = 200. Reversed, voucher and old excluded.
        Payment::create([
            'type' => 'sale_payment',
            'method' => PaymentMethod::Cash->value,
            'amount' => '120.00',
            'paid_on' => '2026-12-18',
        ]);
        Payment::create([
            'type' => 'due_collection',
            'method' => PaymentMethod::Bkash->value,
            'amount' => '80.00',
            'paid_on' => '2026-12-18',
        ]);
        Payment::create([
            'type' => 'sale_payment',
            'method' => PaymentMethod::Cash->value,
            'amount' => '50.00',
            'paid_on' => '2026-12-18',
            'reversed_at' => '2026-12-18 09:00:00',
        ]);
        Payment::create([
            'type' => 'sale_payment',
            'method' => PaymentMethod::Voucher->value,
            'amount' => '30.00',
            'paid_on' => '2026-12-18',
        ]);
        Payment::create([
            'type' => 'sale_payment',
            'method' => PaymentMethod::Cash->value,
            'amount' => '40.00',
            'paid_on' => '2026-12-17',
        ]);

        // Today's active expenses: 100 + 23.50 = 123.50.
        $otherExpense = Expense::factory()->create([
            'category' => ExpenseCategory::Other->value,
            'expense_date' => '2026-12-18',
            'amount' => '100.00',
        ]);
        Expense::factory()->create([
            'category' => ExpenseCategory::Water->value,
            'expense_date' => '2026-12-18',
            'amount' => '23.50',
        ]);
        Expense::factory()->voided()->create([
            'category' => ExpenseCategory::Other->value,
            'expense_date' => '2026-12-18',
            'amount' => '500.00',
        ]);
        Expense::factory()->create([
            'category' => ExpenseCategory::Other->value,
            'expense_date' => '2026-11-20',
            'amount' => '40.00',
        ]);
        Expense::factory()->create([
            'category' => ExpenseCategory::Repair->value,
            'expense_date' => '2026-12-10',
            'amount' => '100.00',
            'livestock_unit_id' => $unit->id,
        ]);

        // Final unit revenue 3000 - direct expense 100 = 2900 profit in poultry.
        $oldSale = $this->createSale('INV-D-REVENUE', '2025-12-01', '3000.00');
        $eggProduct = Product::factory()->create([
            'name_en' => 'Egg Tray',
            'name_bn' => 'ডিমের ট্রে',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'piece',
            'default_price' => '10.00',
            'is_active' => true,
        ]);
        $saleItem = SaleItem::create([
            'sale_id' => $oldSale->id,
            'product_id' => $eggProduct->id,
            'entered_unit' => 'piece',
            'entered_qty' => '300.000',
            'base_qty' => '300.000',
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '3000.00',
            'net_total' => '3000.00',
        ]);
        SaleItemAllocation::create([
            'sale_item_id' => $saleItem->id,
            'livestock_unit_id' => $unit->id,
            'quantity' => '300.000',
            'revenue' => '3000.00',
        ]);

        // Production today: egg 12.5 + 2.5 = 15, milk 8, fish ignored for card.
        $milkProduct = Product::factory()->create([
            'name_en' => 'Milk',
            'kind' => ProductKind::Milk->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'liter',
            'is_active' => true,
        ]);
        $fishProduct = Product::factory()->create([
            'name_en' => 'Fish',
            'kind' => ProductKind::Fish->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'kg',
            'is_active' => true,
        ]);
        Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $eggProduct->id,
            'produced_on' => '2026-12-18',
            'quantity' => '12.500',
        ]);
        Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $eggProduct->id,
            'produced_on' => '2026-12-18',
            'quantity' => '2.500',
        ]);
        Production::factory()->voided()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $eggProduct->id,
            'produced_on' => '2026-12-18',
            'quantity' => '7.000',
        ]);
        Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $eggProduct->id,
            'produced_on' => '2026-12-17',
            'quantity' => '1.500',
        ]);
        Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $milkProduct->id,
            'produced_on' => '2026-12-18',
            'quantity' => '8.000',
        ]);
        Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $fishProduct->id,
            'produced_on' => '2026-12-18',
            'quantity' => '5.000',
        ]);

        // Deaths in the last 7 days (today-6..today): 2 + 3 = 5; older and voided excluded.
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-18',
            'quantity' => '2.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-12',
            'quantity' => '3.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-11',
            'quantity' => '4.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-18',
            'quantity' => '6.000',
            'voided_at' => '2026-12-18 09:50:00',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-18',
            'quantity' => '9.000',
        ]);

        // Low stock: active item with 5 remaining and reorder 10.
        $lowItem = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Layer Feed Low',
            'name_bn' => 'লেয়ার ফিড',
            'unit' => 'kg',
            'reorder_level' => '10.000',
            'is_active' => true,
        ]);
        $reference = Purchase::factory()->create();
        app(ItemStockService::class)->recordInflow($lowItem, '5.000', '100.0000', '2026-12-18', $reference);

        $healthyItem = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Healthy Feed',
            'unit' => 'kg',
            'reorder_level' => '10.000',
            'is_active' => true,
        ]);
        app(ItemStockService::class)->recordInflow($healthyItem, '20.000', '90.0000', '2026-12-18', $reference);

        $inactiveItem = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Inactive Low',
            'unit' => 'kg',
            'reorder_level' => '50.000',
            'is_active' => false,
        ]);
        app(ItemStockService::class)->recordInflow($inactiveItem, '1.000', '80.0000', '2026-12-18', $reference);

        // Vaccines: yesterday overdue, +2 upcoming, +5 outside window; done excluded.
        VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Newcastle overdue',
            'due_on' => '2026-12-17',
            'status' => VaccineScheduleStatus::Pending->value,
        ]);
        VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Fowl pox upcoming',
            'due_on' => '2026-12-20',
            'status' => VaccineScheduleStatus::Pending->value,
        ]);
        VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Later vaccine',
            'due_on' => '2026-12-23',
            'status' => VaccineScheduleStatus::Pending->value,
        ]);
        VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Done vaccine',
            'due_on' => '2026-12-17',
            'status' => VaccineScheduleStatus::Done->value,
        ]);

        $dashboard = app(DashboardService::class)->summary(true);
        $cards = $dashboard['cards'];

        $this->assertSame('750.00', $cards['today_sales']);
        $this->assertSame('200.00', $cards['today_collections']);
        $this->assertSame('250.00', $cards['total_due']);
        $this->assertSame('123.50', $cards['today_expenses']);
        $this->assertSame(['egg' => '15.000', 'milk' => '8.000'], $cards['production_today']);
        $this->assertSame('5.000', $cards['deaths_7_days']);
        $this->assertSame(1, $cards['low_stock']['count']);
        $this->assertCount(1, $cards['low_stock']['items']);
        $this->assertSame('Layer Feed Low', $cards['low_stock']['items'][0]['name']);
        $this->assertSame('5.000', $cards['low_stock']['items'][0]['quantity']);
        $this->assertSame('10.000', $cards['low_stock']['items'][0]['reorder_level']);
        $this->assertSame(['overdue' => 1, 'upcoming' => 1], $cards['vaccines']);
        $this->assertCount(2, $dashboard['vaccine_reminders']);
        $this->assertSame(['overdue', 'upcoming'], array_column($dashboard['vaccine_reminders'], 'status'));
        $this->assertSame('LU-DASH-1', $dashboard['vaccine_reminders'][0]['unit_code']);

        $charts = $dashboard['charts'];
        $this->assertSame('1150.00', $charts['monthly_income_expense']['income'][11]);
        $this->assertSame('120.00', $charts['monthly_income_expense']['income'][10]);
        $this->assertSame('223.50', $charts['monthly_income_expense']['expense'][11]);
        $this->assertSame('40.00', $charts['monthly_income_expense']['expense'][10]);
        $this->assertCount(12, $charts['monthly_income_expense']['labels']);

        $this->assertSame(['Poultry'], $charts['profit_by_sector']['labels']);
        $this->assertSame(['2900.00'], $charts['profit_by_sector']['values']);

        $expenseShare = array_combine(
            $charts['expense_categories']['labels'],
            $charts['expense_categories']['values'],
        );
        $this->assertSame('140.00', $expenseShare[ExpenseCategory::Other->label()]);
        $this->assertSame('23.50', $expenseShare[ExpenseCategory::Water->label()]);
        $this->assertSame('100.00', $expenseShare[ExpenseCategory::Repair->label()]);

        $trend = $charts['production_trend'];
        $datasets = collect($trend['datasets'])->keyBy('kind');
        $this->assertSame('16.500', $datasets['egg']['data'][11]);
        $this->assertSame('8.000', $datasets['milk']['data'][11]);
        $this->assertSame('5.000', $datasets['fish']['data'][11]);

        $response = $this->actingAs($owner)->get(route('dashboard'));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('canSeeMoney', true)
                ->where('dashboard.include_money', true)
                ->where('dashboard.cards.today_sales', '750.00')
                ->where('dashboard.cards.today_collections', '200.00')
                ->where('dashboard.cards.total_due', '250.00')
                ->where('dashboard.cards.today_expenses', '123.50')
                ->where('dashboard.cards.production_today', ['egg' => '15.000', 'milk' => '8.000'])
                ->where('dashboard.cards.deaths_7_days', '5.000')
                ->where('dashboard.cards.low_stock.count', 1)
                ->where('dashboard.cards.low_stock.items.0.name', 'Layer Feed Low')
                ->where('dashboard.cards.vaccines', ['overdue' => 1, 'upcoming' => 1])
                ->has('dashboard.vaccine_reminders', 2)
                ->where('dashboard.vaccine_reminders.0.unit_code', 'LU-DASH-1')
                ->where('dashboard.charts.monthly_income_expense.income.11', '1150.00')
                ->where('dashboard.charts.monthly_income_expense.income.10', '120.00')
                ->where('dashboard.charts.monthly_income_expense.expense.11', '223.50')
                ->where('dashboard.charts.monthly_income_expense.expense.10', '40.00')
                ->has('dashboard.charts.monthly_income_expense.labels', 12)
                ->where('dashboard.charts.profit_by_sector.labels', ['Poultry'])
                ->where('dashboard.charts.profit_by_sector.values', ['2900.00'])
                ->has('dashboard.charts.expense_categories.labels')
                ->has('dashboard.charts.production_trend.datasets', 3)
                ->where('labels.cards.today_sales', __('admin.dashboard.cards.today_sales'))
                ->where('labels.charts.monthly_income_expense', __('admin.dashboard.charts.monthly_income_expense'))
                ->where('labels.charts.last_6_months', __('admin.dashboard.charts.last_6_months'))
                ->where('labels.charts.financial_series', __('admin.dashboard.charts.financial_series'))
                ->where('labels.modules_hint', __('admin.dashboard.modules_hint'))
                ->where('auth.user.role', 'owner')
                ->missing('auth.user.email')
                ->missing('user')
            );

        $response->assertDontSee('password')
            ->assertDontSee('remember_token');
    }

    public function test_worker_dashboard_omits_money_cards_and_money_charts(): void
    {
        $worker = $this->userWithRole('worker');

        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $unit = LivestockUnit::factory()->create([
            'code' => 'LU-DASH-W',
            'species_id' => $poultry->id,
        ]);
        $this->createSale('INV-W-001', '2026-12-18', '777.77');

        $eggProduct = Product::factory()->create([
            'name_en' => 'Egg',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'piece',
            'is_active' => true,
        ]);
        Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $eggProduct->id,
            'produced_on' => '2026-12-18',
            'quantity' => '4.000',
        ]);

        $summary = app(DashboardService::class)->summary(false);
        $this->assertFalse($summary['include_money']);
        $this->assertArrayNotHasKey('today_sales', $summary['cards']);
        $this->assertArrayNotHasKey('today_collections', $summary['cards']);
        $this->assertArrayNotHasKey('total_due', $summary['cards']);
        $this->assertArrayNotHasKey('today_expenses', $summary['cards']);
        $this->assertArrayHasKey('production_today', $summary['cards']);
        $this->assertArrayNotHasKey('monthly_income_expense', $summary['charts']);
        $this->assertArrayNotHasKey('profit_by_sector', $summary['charts']);
        $this->assertArrayNotHasKey('expense_categories', $summary['charts']);
        $this->assertArrayHasKey('production_trend', $summary['charts']);

        $response = $this->actingAs($worker)->get(route('dashboard'));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('canSeeMoney', false)
                ->where('dashboard.include_money', false)
                ->where('dashboard.cards.production_today.egg', '4.000')
                ->has('dashboard.cards.production_today')
                ->missing('dashboard.cards.today_sales')
                ->missing('dashboard.cards.today_collections')
                ->missing('dashboard.cards.total_due')
                ->missing('dashboard.cards.today_expenses')
                ->missing('dashboard.charts.monthly_income_expense')
                ->missing('dashboard.charts.profit_by_sector')
                ->missing('dashboard.charts.expense_categories')
                ->has('dashboard.charts.production_trend')
                ->missing('labels.cards.today_sales')
                ->missing('labels.charts.monthly_income_expense')
                ->where('labels.charts.period', __('admin.dashboard.charts.period'))
                ->where('labels.charts.production_series', __('admin.dashboard.charts.production_series'))
            );

        $response->assertDontSee('777.77')
            ->assertDontSee('today_sales')
            ->assertDontSee('profit_by_sector')
            ->assertDontSee('monthly_income_expense')
            ->assertDontSee('expense_categories');
    }

    private function createSale(
        string $invoiceNo,
        string $soldOn,
        string $total,
        SaleStatus $status = SaleStatus::Completed,
    ): Sale {
        return Sale::create([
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
    }
}
