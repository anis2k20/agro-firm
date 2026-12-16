<?php

namespace Database\Factories;

use App\Enums\SpeciesCategory;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseAllocation>
 */
class ExpenseAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $percent = '10.00';
        $amount = '10.00';

        return [
            'expense_id' => Expense::factory(),
            'sector' => SpeciesCategory::Fish->value,
            'percent' => $percent,
            'amount' => $amount,
        ];
    }
}
