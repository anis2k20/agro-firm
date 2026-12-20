<?php

namespace Tests\Feature\M5;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use App\Models\LivestockUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_direct_expense_is_stored_on_one_unit_with_audit(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();

        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Labor->value,
            'expense_date' => now()->toDateString(),
            'amount' => '150.50',
            'description' => 'Shed cleaning labor',
            'livestock_unit_id' => $unit->id,
            'is_shared' => '0',
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::query()->firstOrFail();
        $this->assertFalse($expense->is_shared);
        $this->assertSame($unit->id, $expense->livestock_unit_id);
        $this->assertSame('150.50', $expense->amount);
        $this->assertSame($owner->id, $expense->created_by);
        $this->assertSame(0, ExpenseAllocation::query()->count());

        $this->assertDatabaseHas('activity_log', [
            'event' => 'expenses.created',
            'subject_type' => $expense->getMorphClass(),
            'subject_id' => $expense->id,
        ]);
    }

    public function test_shared_expense_splits_by_sector_percent_and_requested_amount(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Electricity->value,
            'expense_date' => now()->toDateString(),
            'amount' => '100.00',
            'description' => 'Farm electricity bill',
            'is_shared' => '1',
            'allocations' => [
                ['sector' => 'fish', 'percent' => '33.33'],
                ['sector' => 'poultry', 'percent' => '66.67'],
            ],
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::query()->with('allocations')->firstOrFail();
        $this->assertTrue($expense->is_shared);
        $this->assertNull($expense->livestock_unit_id);
        $this->assertSame('100.00', $expense->amount);
        $this->assertSame('100.00', $expense->allocatedTotal());
        $this->assertSame('0.00', $expense->unallocatedAmount());

        $allocations = $expense->allocations
            ->sortBy(fn (ExpenseAllocation $allocation): string => $allocation->sector->value)
            ->values();
        $this->assertCount(2, $allocations);
        $this->assertSame('fish', $allocations[0]->sector->value);
        $this->assertSame('33.33', $allocations[0]->amount);
        $this->assertSame('poultry', $allocations[1]->sector->value);
        $this->assertSame('66.67', $allocations[1]->amount);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'expenses.created',
            'subject_type' => $expense->getMorphClass(),
            'subject_id' => $expense->id,
        ]);
    }

    public function test_shared_expense_allows_under_100_percent_and_leaves_remainder_unallocated(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Repair->value,
            'expense_date' => now()->toDateString(),
            'amount' => '100.00',
            'description' => 'Pump repair',
            'is_shared' => '1',
            'allocations' => [
                ['sector' => 'fish', 'percent' => '33.33'],
            ],
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::query()->with('allocations')->firstOrFail();
        $this->assertSame('33.33', $expense->allocatedTotal());
        $this->assertSame('66.67', $expense->unallocatedAmount());
        $this->assertSame('33.33', $expense->allocations->firstOrFail()->amount);
    }

    public function test_allocation_validation_enforces_rules(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $today = now()->toDateString();

        // Percentages above 100
        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Other->value,
            'expense_date' => $today,
            'amount' => '100',
            'description' => 'Too much',
            'is_shared' => '1',
            'allocations' => [
                ['sector' => 'fish', 'percent' => '60'],
                ['sector' => 'poultry', 'percent' => '41'],
            ],
        ])->assertSessionHasErrors('allocations');

        // Shared expense cannot point at a unit
        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Other->value,
            'expense_date' => $today,
            'amount' => '100',
            'description' => 'Shared with unit',
            'is_shared' => '1',
            'livestock_unit_id' => $unit->id,
        ])->assertSessionHasErrors('livestock_unit_id');

        // Direct expense requires a unit
        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Other->value,
            'expense_date' => $today,
            'amount' => '100',
            'description' => 'Direct without unit',
            'is_shared' => '0',
        ])->assertSessionHasErrors('livestock_unit_id');

        // Direct expense cannot carry allocations
        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => ExpenseCategory::Other->value,
            'expense_date' => $today,
            'amount' => '100',
            'description' => 'Direct with alloc',
            'is_shared' => '0',
            'livestock_unit_id' => $unit->id,
            'allocations' => [
                ['sector' => 'fish', 'percent' => '10'],
            ],
        ])->assertSessionHasErrors('allocations');

        // Bad percents, duplicate sector, unknown category
        $this->actingAs($owner)->post(route('expenses.store'), [
            'category' => 'invalid',
            'expense_date' => $today,
            'amount' => '0',
            'description' => '',
            'is_shared' => '1',
            'allocations' => [
                ['sector' => 'fish', 'percent' => '0'],
                ['sector' => 'fish', 'percent' => '101'],
            ],
        ])->assertSessionHasErrors([
            'category',
            'amount',
            'description',
            'allocations.0.percent',
            'allocations.1.percent',
            'allocations.1.sector',
        ]);

        $this->assertSame(0, Expense::query()->count());
        $this->assertSame(0, ExpenseAllocation::query()->count());
    }

    public function test_void_expense_logs_audit_and_blocks_double_void(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $expense = Expense::factory()->create([
            'livestock_unit_id' => $unit->id,
            'is_shared' => false,
        ]);

        $this->actingAs($owner)
            ->post(route('expenses.void', $expense), ['void_reason' => 'Entered twice'])
            ->assertRedirect(route('expenses.index'))
            ->assertSessionHas('status');

        $expense->refresh();
        $this->assertNotNull($expense->voided_at);
        $this->assertSame('Entered twice', $expense->void_reason);
        $this->assertSame($owner->id, $expense->voided_by);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'expenses.voided',
            'subject_type' => $expense->getMorphClass(),
            'subject_id' => $expense->id,
        ]);

        $this->actingAs($owner)
            ->post(route('expenses.void', $expense), ['void_reason' => 'Again'])
            ->assertSessionHasErrors('void_reason');
    }
}
