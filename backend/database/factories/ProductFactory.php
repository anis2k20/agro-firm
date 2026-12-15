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
}
