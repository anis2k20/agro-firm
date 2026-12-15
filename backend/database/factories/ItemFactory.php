<?php

namespace Database\Factories;

use App\Enums\ItemType;
use App\Enums\ItemUnit;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(ItemType::cases())->value,
            'name_bn' => 'মালামাল '.fake()->unique()->numerify('###'),
            'name_en' => 'Item '.fake()->unique()->numerify('###'),
            'unit' => fake()->randomElement(ItemUnit::cases())->value,
            'reorder_level' => fake()->randomFloat(3, 0, 100),
            'default_withdrawal_days' => fake()->numberBetween(0, 30),
            'is_active' => true,
        ];
    }
}
