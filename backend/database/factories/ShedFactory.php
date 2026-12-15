<?php

namespace Database\Factories;

use App\Enums\SpeciesCategory;
use App\Models\Shed;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shed>
 */
class ShedFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Shed '.fake()->unique()->numerify('###'),
            'species_category' => fake()->randomElement(SpeciesCategory::cases())->value,
            'capacity' => fake()->numberBetween(50, 5000),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
