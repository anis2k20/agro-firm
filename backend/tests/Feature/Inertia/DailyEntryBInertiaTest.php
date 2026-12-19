<?php

namespace Tests\Feature\Inertia;

use App\Enums\BaseUnit;
use App\Enums\ExpenseCategory;
use App\Enums\ProductKind;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Product;
use App\Models\Production;
use App\Models\ProductLot;
use App\Models\WaterLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class DailyEntryBInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_expenses_index_props_are_whitelisted_and_include_allocations(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);

        $direct = Expense::factory()->create([
            'category' => ExpenseCategory::Labor->value,
            'expense_date' => '2026-01-15',
            'amount' => '150.50',
            'description' => 'Shed cleaning labor',
            'livestock_unit_id' => $unit->id,
            'is_shared' => false,
        ]);

        $shared = Expense::factory()->shared()->create([
            'category' => ExpenseCategory::Electricity->value,
            'expense_date' => '2026-01-16',
            'amount' => '100.00',
            'description' => 'Farm electricity bill',
        ]);

        ExpenseAllocation::factory()->create([
            'expense_id' => $shared->id,
            'sector' => SpeciesCategory::Fish->value,
            'percent' => '33.33',
            'amount' => '33.33',
        ]);
        ExpenseAllocation::factory()->create([
            'expense_id' => $shared->id,
            'sector' => SpeciesCategory::Poultry->value,
            'percent' => '66.67',
            'amount' => '66.67',
        ]);

        $response = $this->actingAs($owner)->get(route('expenses.index'));

        $response->assertOk()
            ->assertSee('Farm electricity bill')
            ->assertSee('Shed cleaning labor')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Expenses/Index')
                ->where('title', __('admin.expenses.title'))
                ->where('hint', __('admin.expenses.create_hint'))
                ->where('can.manage', true)
                ->where('can.void', true)
                ->where('urls.index', route('expenses.index'))
                ->where('urls.create', route('expenses.create'))
                ->where('labels.shared', __('admin.expenses.fields.shared'))
                ->where('labels.direct', __('admin.expenses.fields.direct'))
                ->where('labels.allocated_total', __('admin.expenses.fields.allocated_total'))
                ->where('labels.unallocated', __('admin.expenses.fields.unallocated'))
                ->where('labels.void_action', __('admin.expenses.fields.void_action'))
                ->has('records.data', 2)
                ->where('records.data', function ($rows) use ($direct, $shared, $unit): bool {
                    $rows = collect($rows)->map(fn ($row): array => is_array($row) ? $row : $row->toArray());

                    $sharedRow = $rows->firstWhere('id', $shared->id);
                    $directRow = $rows->firstWhere('id', $direct->id);

                    if ($sharedRow === null || $directRow === null) {
                        return false;
                    }

                    $allocations = collect($sharedRow['allocations'] ?? [])->keyBy('sector');

                    return $sharedRow['expense_date'] === '16/01/2026'
                        && $sharedRow['category'] === 'electricity'
                        && $sharedRow['category_label'] === __('admin.enums.electricity')
                        && $sharedRow['amount'] === '100.00'
                        && $sharedRow['is_shared'] === true
                        && $sharedRow['allocated_total'] === '100.00'
                        && $sharedRow['unallocated'] === '0.00'
                        && $sharedRow['livestock_unit_code'] === null
                        && $sharedRow['unit_show_url'] === null
                        && $sharedRow['is_voided'] === false
                        && $sharedRow['void_url'] === route('expenses.void', $shared)
                        && $allocations->count() === 2
                        && ($allocations['fish']['sector_label'] ?? null) === __('admin.enums.fish')
                        && ($allocations['fish']['percent'] ?? null) === '33.33'
                        && ($allocations['fish']['amount'] ?? null) === '33.33'
                        && ! array_key_exists('expense_id', $allocations['fish'])
                        && ! array_key_exists('livestockUnit', $sharedRow)
                        && ! array_key_exists('voider', $sharedRow)
                        && ! array_key_exists('creator', $sharedRow)
                        && $directRow['expense_date'] === '15/01/2026'
                        && $directRow['category'] === 'labor'
                        && $directRow['category_label'] === __('admin.enums.labor')
                        && $directRow['amount'] === '150.50'
                        && $directRow['description'] === 'Shed cleaning labor'
                        && $directRow['is_shared'] === false
                        && $directRow['allocations'] === []
                        && $directRow['livestock_unit_code'] === 'BAT-2026-001'
                        && $directRow['unit_show_url'] === route('livestock-units.show', $unit)
                        && $directRow['void_url'] === route('expenses.void', $direct);
                })
                ->missing('expenses')
                ->missing('canManage')
                ->missing('canVoid')
            );
    }

    public function test_expense_create_props_and_shared_expense_validation_errors(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $today = now()->toDateString();

        $this->actingAs($owner)->get(route('expenses.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Expenses/Create')
                ->where('title', __('admin.expenses.create_title'))
                ->where('hint', __('admin.expenses.create_hint'))
                ->where('today', $today)
                ->where('options.units.'.$unit->id, 'BAT-2026-001')
                ->where('options.categories.labor', __('admin.enums.labor'))
                ->where('options.sectors.fish', __('admin.enums.fish'))
                ->where('urls.store', route('expenses.store'))
                ->where('urls.index', route('expenses.index'))
                ->where('labels.details', __('admin.expenses.sections.details'))
                ->where('labels.allocations', __('admin.expenses.sections.allocations'))
                ->where('labels.is_shared_hint', __('admin.expenses.fields.is_shared_hint'))
                ->missing('unitOptions')
                ->missing('categoryOptions')
                ->missing('sectorOptions')
            );

        $this->actingAs($owner)
            ->from(route('expenses.create'))
            ->post(route('expenses.store'), [
                'category' => ExpenseCategory::Electricity->value,
                'expense_date' => $today,
                'amount' => '100.00',
                'description' => 'Farm electricity bill',
                'is_shared' => true,
                'allocations' => [
                    ['sector' => 'fish', 'percent' => '60'],
                    ['sector' => 'poultry', 'percent' => '50'],
                ],
            ])
            ->assertRedirect(route('expenses.create'));

        $this->actingAs($owner)->get(route('expenses.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Expenses/Create')
                ->has('errors')
                ->has('errors.allocations')
            );

        $this->actingAs($owner)
            ->from(route('expenses.create'))
            ->post(route('expenses.store'), [
                'category' => ExpenseCategory::Other->value,
                'expense_date' => $today,
                'amount' => '100.00',
                'description' => 'Bad percent',
                'is_shared' => true,
                'allocations' => [
                    ['sector' => 'fish', 'percent' => '0'],
                ],
            ])
            ->assertRedirect(route('expenses.create'));

        $this->actingAs($owner)->get(route('expenses.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Expenses/Create')
                ->has('errors')
                ->where('errors', function ($errors): bool {
                    $data = is_array($errors) ? $errors : $errors->toArray();

                    return array_key_exists('allocations.0.percent', $data);
                })
            );
    }

    public function test_expense_void_requires_reason_and_updates_list_props(): void
    {
        $owner = $this->userWithRole('owner');
        $expense = Expense::factory()->create([
            'livestock_unit_id' => LivestockUnit::factory()->create()->id,
            'is_shared' => false,
        ]);

        $this->actingAs($owner)
            ->post(route('expenses.void', $expense), ['void_reason' => 'no'])
            ->assertSessionHasErrors('void_reason');

        $this->actingAs($owner)
            ->post(route('expenses.void', $expense), ['void_reason' => 'Entered twice'])
            ->assertRedirect(route('expenses.index'))
            ->assertSessionHas('status', __('admin.messages.expense_voided'));

        $this->actingAs($owner)->get(route('expenses.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Expenses/Index')
                ->where('records.data.0.is_voided', true)
                ->where('records.data.0.void_reason', 'Entered twice')
                ->missing('records.data.0.void_url')
            );
    }

    public function test_worker_water_logs_index_props_and_quick_entry(): void
    {
        $worker = $this->userWithRole('worker');
        $pond = Pond::factory()->create(['name' => 'East Pond']);
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $log = WaterLog::factory()->create([
            'pond_id' => $pond->id,
            'livestock_unit_id' => $unit->id,
            'logged_on' => '2026-01-15',
            'ph' => '7.20',
            'temperature_c' => '26.5',
            'dissolved_oxygen' => '5.50',
            'notes' => 'Clear water',
            'created_by' => $worker->id,
        ]);

        $response = $this->actingAs($worker)->get(route('water-logs.index'));

        $response->assertOk()
            ->assertSee('East Pond')
            ->assertSee('BAT-2026-001')
            ->assertInertia(fn (Assert $page) => $page
                ->component('WaterLogs/Index')
                ->where('title', __('admin.water_logs.title'))
                ->where('hint', __('admin.water_logs.quick_hint'))
                ->where('today', now()->toDateString())
                ->where('can.manage', true)
                ->where('urls.index', route('water-logs.index'))
                ->where('urls.store', route('water-logs.store'))
                ->where('labels.quick_entry', __('admin.water_logs.quick_entry'))
                ->where('labels.list_title', __('admin.water_logs.list_title'))
                ->where('options.ponds.'.$pond->id, 'East Pond')
                ->where('options.units.'.$unit->id, 'BAT-2026-001')
                ->has('records.data', 1)
                ->where('records.data.0', function ($row) use ($log, $unit, $worker): bool {
                    $data = is_array($row) ? $row : $row->toArray();

                    return $data['id'] === $log->id
                        && $data['logged_on'] === '15/01/2026'
                        && $data['pond_name'] === 'East Pond'
                        && $data['livestock_unit_code'] === 'BAT-2026-001'
                        && $data['unit_show_url'] === route('livestock-units.show', $unit)
                        && $data['ph'] === '7.20'
                        && $data['temperature_c'] === '26.5'
                        && $data['dissolved_oxygen'] === '5.50'
                        && $data['notes'] === 'Clear water'
                        && $data['created_by_name'] === $worker->name
                        && ! array_key_exists('pond', $data)
                        && ! array_key_exists('livestockUnit', $data)
                        && ! array_key_exists('creator', $data)
                        && ! array_key_exists('created_by', $data);
                })
                ->missing('logs')
                ->missing('pondOptions')
                ->missing('unitOptions')
                ->missing('canManage')
            );

        $this->actingAs($worker)
            ->post(route('water-logs.store'), [
                'pond_id' => $pond->id,
                'livestock_unit_id' => $unit->id,
                'logged_on' => now()->toDateString(),
                'ph' => '7.5',
                'temperature_c' => '27.4',
                'dissolved_oxygen' => '6.25',
                'notes' => 'Morning reading',
            ])
            ->assertRedirect(route('water-logs.index'))
            ->assertSessionHas('status', __('admin.messages.water_log_created'));

        $created = WaterLog::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('7.50', $created->ph);
        $this->assertSame('27.4', $created->temperature_c);
        $this->assertSame('6.25', $created->dissolved_oxygen);
        $this->assertSame($worker->id, $created->created_by);

        $this->actingAs($worker)
            ->from(route('water-logs.index'))
            ->post(route('water-logs.store'), [
                'pond_id' => 999999,
                'livestock_unit_id' => 999999,
                'logged_on' => now()->addDay()->toDateString(),
                'ph' => '15',
                'temperature_c' => '101',
                'dissolved_oxygen' => '-1',
                'notes' => str_repeat('x', 2001),
            ])
            ->assertRedirect(route('water-logs.index'));

        $this->actingAs($worker)->get(route('water-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('WaterLogs/Index')
                ->has('errors')
                ->has('errors.pond_id')
                ->has('errors.livestock_unit_id')
                ->has('errors.logged_on')
                ->has('errors.ph')
                ->has('errors.temperature_c')
                ->has('errors.dissolved_oxygen')
                ->has('errors.notes')
            );
    }

    public function test_production_index_filters_props_and_worker_has_no_void_urls(): void
    {
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $otherUnit = LivestockUnit::factory()->create(['code' => 'BAT-2026-002']);
        $egg = $this->lotProduct('Egg', BaseUnit::Piece);

        Product::factory()->direct()->create(['name_en' => 'Live bird', 'is_active' => true]);
        Product::factory()->lot()->create(['name_en' => 'Inactive milk', 'is_active' => false]);

        $todayProduction = Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '120.000',
            'notes' => 'Morning collection',
        ]);
        ProductLot::factory()->forProduction($todayProduction)->create([
            'quantity_remaining' => '90.000',
        ]);

        $yesterdayProduction = Production::factory()->create([
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->subDay()->toDateString(),
            'quantity' => '40.000',
        ]);
        ProductLot::factory()->forProduction($yesterdayProduction)->create();

        $otherUnitProduction = Production::factory()->create([
            'livestock_unit_id' => $otherUnit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '15.000',
        ]);
        ProductLot::factory()->forProduction($otherUnitProduction)->create();

        $today = now()->toDateString();

        $this->actingAs($worker)->get(route('productions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Productions/Index')
                ->where('title', __('admin.productions.title'))
                ->where('hint', __('admin.productions.quick_hint'))
                ->where('today', $today)
                ->where('filters.date', $today)
                ->where('filters.livestock_unit_id', null)
                ->where('can.manage', true)
                ->where('can.void', false)
                ->where('urls.index', route('productions.index'))
                ->where('urls.store', route('productions.store'))
                ->where('labels.list_title', __('admin.productions.list_title', ['date' => now()->format('d/m/Y')]))
                ->where('labels.all_dates', __('admin.productions.all_dates'))
                ->where('labels.void_action', __('admin.productions.fields.void_action'))
                ->where('options.units.'.$unit->id, 'BAT-2026-001')
                ->where('options.products.'.$egg->id, fn (string $label): bool => str_contains($label, 'Egg'))
                ->where('options.products', fn ($products): bool => count($products) === 1)
                ->has('records.data', 2)
                ->where('records.data', function ($rows) use ($todayProduction, $otherUnitProduction, $unit): bool {
                    $rows = collect($rows)->map(fn ($row): array => is_array($row) ? $row : $row->toArray());
                    $row = $rows->firstWhere('id', $todayProduction->id);

                    return $row !== null
                        && $rows->contains('id', $otherUnitProduction->id)
                        && $row['produced_on'] === now()->format('d/m/Y')
                        && $row['livestock_unit_code'] === 'BAT-2026-001'
                        && $row['unit_show_url'] === route('livestock-units.show', $unit)
                        && $row['product_name'] === 'Egg'
                        && $row['base_unit_label'] === BaseUnit::Piece->label()
                        && $row['quantity'] === '120.000'
                        && $row['lot_remaining'] === '90.000'
                        && $row['notes'] === 'Morning collection'
                        && $row['is_voided'] === false
                        && ! array_key_exists('void_url', $row)
                        && ! array_key_exists('livestockUnit', $row)
                        && ! array_key_exists('product', $row)
                        && ! array_key_exists('lot', $row)
                        && ! array_key_exists('creator', $row)
                        && ! array_key_exists('voider', $row);
                })
                ->missing('productions')
                ->missing('unitOptions')
                ->missing('productOptions')
                ->missing('canManage')
                ->missing('canVoid')
            );

        $this->actingAs($worker)
            ->get(route('productions.index', ['date' => 'all', 'livestock_unit_id' => $unit->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Productions/Index')
                ->where('filters.date', 'all')
                ->where('filters.livestock_unit_id', $unit->id)
                ->where('labels.list_title', __('admin.productions.all_dates_title'))
                ->has('records.data', 2)
                ->where('records.data', function ($rows) use ($todayProduction, $yesterdayProduction): bool {
                    $rows = collect($rows)->map(fn ($row): array => is_array($row) ? $row : $row->toArray());

                    return $rows->contains('id', $todayProduction->id)
                        && $rows->contains('id', $yesterdayProduction->id);
                })
            );

        $this->actingAs($worker)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => $today,
            'quantity' => '30',
            'notes' => 'Worker entry',
        ])->assertRedirect(route('productions.index'))
            ->assertSessionHas('status', __('admin.messages.production_created'));

        $this->assertSame('30.000', ProductLot::query()->orderByDesc('id')->firstOrFail()->quantity_remaining);

        $this->actingAs($worker)
            ->post(route('productions.void', $todayProduction), ['void_reason' => 'not allowed'])
            ->assertForbidden();
    }

    public function test_production_index_reports_when_no_lot_products_exist(): void
    {
        $owner = $this->userWithRole('owner');
        Product::factory()->direct()->create(['is_active' => true]);

        $this->actingAs($owner)->get(route('productions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Productions/Index')
                ->where('options.products', fn ($products): bool => count($products) === 0)
                ->where('labels.no_lot_products', __('admin.productions.no_lot_products'))
            );
    }

    public function test_owner_production_void_flow_and_consumed_lot_error_prop(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', BaseUnit::Piece);

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '120',
        ])->assertRedirect(route('productions.index'));

        $production = Production::query()->firstOrFail();

        $this->actingAs($owner)->get(route('productions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Productions/Index')
                ->where('can.void', true)
                ->where('records.data.0.id', $production->id)
                ->where('records.data.0.void_url', route('productions.void', $production))
            );

        $this->actingAs($owner)
            ->post(route('productions.void', $production), ['void_reason' => 'no'])
            ->assertSessionHasErrors('void_reason');

        $this->actingAs($owner)
            ->post(route('productions.void', $production), ['void_reason' => 'Wrong unit recorded'])
            ->assertRedirect(route('productions.index'))
            ->assertSessionHas('status', __('admin.messages.production_voided'));

        $this->actingAs($owner)->get(route('productions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Productions/Index')
                ->where('records.data.0.is_voided', true)
                ->where('records.data.0.void_reason', 'Wrong unit recorded')
                ->missing('records.data.0.void_url')
            );

        $this->assertSame('0.000', ProductLot::query()->firstOrFail()->quantity_remaining);

        $this->actingAs($owner)->post(route('productions.store'), [
            'livestock_unit_id' => $unit->id,
            'product_id' => $egg->id,
            'produced_on' => now()->toDateString(),
            'quantity' => '40',
        ])->assertRedirect(route('productions.index'));

        $second = Production::query()->orderByDesc('id')->firstOrFail();
        $lot = ProductLot::query()->where('production_id', $second->id)->firstOrFail();
        $lot->quantity_remaining = '10.000';
        $lot->save();

        $this->actingAs($owner)
            ->from(route('productions.index'))
            ->post(route('productions.void', $second), ['void_reason' => 'Mistake'])
            ->assertRedirect(route('productions.index'));

        $this->actingAs($owner)->get(route('productions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Productions/Index')
                ->has('errors')
                ->has('errors.production')
            );
    }

    public function test_guests_are_redirected_and_cashier_is_forbidden_from_daily_entry_b(): void
    {
        $expense = Expense::factory()->create();
        $production = Production::factory()->create();
        ProductLot::factory()->forProduction($production)->create();

        foreach ([
            route('expenses.index'),
            route('expenses.create'),
            route('water-logs.index'),
            route('productions.index'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post(route('expenses.store'), [])->assertRedirect(route('login'));
        $this->post(route('expenses.void', $expense), ['void_reason' => 'Missing'])->assertRedirect(route('login'));
        $this->post(route('water-logs.store'), [])->assertRedirect(route('login'));
        $this->post(route('productions.store'), [])->assertRedirect(route('login'));
        $this->post(route('productions.void', $production), ['void_reason' => 'Missing'])->assertRedirect(route('login'));

        $cashier = $this->userWithRole('cashier');

        foreach ([
            route('expenses.index'),
            route('expenses.create'),
            route('water-logs.index'),
            route('productions.index'),
        ] as $url) {
            $this->actingAs($cashier)->get($url)->assertForbidden();
        }

        $this->actingAs($cashier)->post(route('expenses.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('expenses.void', $expense), ['void_reason' => 'nope'])->assertForbidden();
        $this->actingAs($cashier)->post(route('water-logs.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('productions.store'), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('productions.void', $production), ['void_reason' => 'nope'])->assertForbidden();
    }

    private function lotProduct(string $nameEn, BaseUnit $baseUnit): Product
    {
        return Product::factory()->create([
            'name_en' => $nameEn,
            'name_bn' => $nameEn,
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => $baseUnit->value,
            'is_active' => true,
        ]);
    }
}
