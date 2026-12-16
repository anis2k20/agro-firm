<?php

namespace Database\Factories;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => ExpenseCategory::Other->value,
            'expense_date' => now()->toDateString(),
            'amount' => '100.00',
            'description' => 'Test expense',
            'livestock_unit_id' => null,
            'is_shared' => false,
            'voided_at' => null,
            'void_reason' => null,
            'voided_by' => null,
            'created_by' => null,
        ];
    }

    public function shared(): static
    {
        return $this->state(fn (): array => [
            'is_shared' => true,
        ]);
    }

    public function voided(): static
    {
        return $this->state(fn (): array => [
            'voided_at' => now(),
            'void_reason' => 'Test void',
        ]);
    }
}
