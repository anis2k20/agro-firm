<?php

namespace Database\Factories;

use App\Models\Pond;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pond>
 */
class PondFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Pond '.fake()->unique()->numerify('###'),
            'area_decimal' => fake()->randomFloat(2, 10, 500),
            'depth_ft' => fake()->randomFloat(2, 3, 15),
            'is_active' => true,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
