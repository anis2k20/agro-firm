<?php

namespace Database\Factories;

use App\Models\LivestockUnit;
use App\Models\Species;
use App\Models\UnitStocking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitStocking>
 */
class UnitStockingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'livestock_unit_id' => LivestockUnit::factory(),
            'species_id' => Species::factory(),
            'quantity' => fake()->numberBetween(50, 5000),
            'avg_weight_g' => fake()->randomFloat(2, 5, 150),
            'stocked_on' => now()->toDateString(),
        ];
    }
}
