<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_no' => 'PUR-'.now()->format('Ym').'-'.fake()->unique()->numerify('####'),
            'supplier_id' => Supplier::factory(),
            'purchased_on' => now()->toDateString(),
            'total' => '0.00',
            'paid_amount' => '0.00',
            'notes' => null,
            'voided_at' => null,
            'void_reason' => null,
            'voided_by' => null,
            'created_by' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (): array => [
            'voided_at' => now(),
            'void_reason' => 'Test void',
        ]);
    }
}
