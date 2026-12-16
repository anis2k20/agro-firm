<?php

namespace Database\Factories;

use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Production;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Production>
 */
class ProductionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'livestock_unit_id' => LivestockUnit::factory(),
            'product_id' => Product::factory()->lot(),
            'produced_on' => now()->toDateString(),
            'quantity' => '10.000',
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
