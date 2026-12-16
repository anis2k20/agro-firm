<?php

namespace Database\Factories;

use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Production;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductLot>
 */
class ProductLotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = '10.000';

        return [
            'product_id' => Product::factory()->lot(),
            'livestock_unit_id' => LivestockUnit::factory(),
            'production_id' => null,
            'produced_on' => now()->toDateString(),
            'quantity_in' => $quantity,
            'quantity_remaining' => $quantity,
        ];
    }

    public function forProduction(Production $production): static
    {
        return $this->state(fn (): array => [
            'product_id' => $production->product_id,
            'livestock_unit_id' => $production->livestock_unit_id,
            'production_id' => $production->getKey(),
            'produced_on' => $production->produced_on?->toDateString(),
            'quantity_in' => (string) $production->quantity,
            'quantity_remaining' => (string) $production->quantity,
        ]);
    }
}
