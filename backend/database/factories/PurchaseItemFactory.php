<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseItem>
 */
class PurchaseItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 100).'.000';
        $unitPrice = fake()->numberBetween(1, 100).'.0000';

        return [
            'purchase_id' => Purchase::factory(),
            'item_id' => Item::factory(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_total' => MoneyMath::money(MoneyMath::mul($quantity, $unitPrice, 8)),
        ];
    }
}
