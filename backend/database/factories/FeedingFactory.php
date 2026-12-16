<?php

namespace Database\Factories;

use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feeding>
 */
class FeedingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'livestock_unit_id' => LivestockUnit::factory(),
            'item_id' => Item::factory(),
            'fed_on' => now()->toDateString(),
            'quantity' => '1.000',
            'unit_cost' => '0.0000',
            'total_cost' => '0.00',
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
