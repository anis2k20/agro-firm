<?php

namespace Database\Factories;

use App\Enums\BaseUnit;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_bn' => 'পণ্য '.fake()->unique()->numerify('###'),
            'name_en' => 'Product '.fake()->unique()->numerify('###'),
            'kind' => fake()->randomElement(ProductKind::cases())->value,
            'stock_mode' => fake()->randomElement(StockMode::cases())->value,
            'base_unit' => fake()->randomElement(BaseUnit::cases())->value,
            'unit_options' => null,
            'default_price' => fake()->randomFloat(2, 10, 5000),
            'portal_visibility' => fake()->randomElement(PortalVisibility::cases())->value,
            'is_active' => true,
        ];
    }

    /**
     * Products that keep stock in lots (egg, milk, fish).
     */
    public function lot(): static
    {
        return $this->state(fn (): array => [
            'kind' => fake()->randomElement([ProductKind::Egg, ProductKind::Milk, ProductKind::Fish])->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => fake()->randomElement([BaseUnit::Piece, BaseUnit::Kg, BaseUnit::Liter])->value,
        ]);
    }

    /**
     * Products sold straight from a livestock unit (live bird, goat, cow).
     */
    public function direct(): static
    {
        return $this->state(fn (): array => [
            'kind' => fake()->randomElement([ProductKind::Bird, ProductKind::Goat, ProductKind::Cow])->value,
            'stock_mode' => StockMode::Direct->value,
            'base_unit' => BaseUnit::Head->value,
        ]);
    }
}
