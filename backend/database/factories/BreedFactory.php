<?php

namespace Database\Factories;

use App\Models\Breed;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Breed>
 */
class BreedFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'species_id' => Species::factory(),
            'name_bn' => 'জাত '.fake()->unique()->numerify('###'),
            'name_en' => 'Breed '.fake()->unique()->numerify('###'),
        ];
    }
}
