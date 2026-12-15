<?php

namespace Database\Factories;

use App\Enums\SpeciesCategory;
use App\Enums\TrackingMode;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Species>
 */
class SpeciesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_bn' => 'প্রজাতি '.fake()->unique()->numerify('###'),
            'name_en' => 'Species '.fake()->unique()->numerify('###'),
            'category' => fake()->randomElement(SpeciesCategory::cases())->value,
            'tracking_mode' => fake()->randomElement(TrackingMode::cases())->value,
        ];
    }

    public function fish(): static
    {
        return $this->state(fn (): array => [
            'category' => SpeciesCategory::Fish->value,
            'tracking_mode' => TrackingMode::PondCycle->value,
        ]);
    }
}
