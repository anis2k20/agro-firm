<?php

namespace Database\Factories;

use App\Enums\LivestockStatus;
use App\Enums\TrackingMode;
use App\Models\LivestockUnit;
use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LivestockUnit>
 */
class LivestockUnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'LU-'.fake()->unique()->numerify('######'),
            'tracking_mode' => TrackingMode::Batch->value,
            'species_id' => Species::factory(),
            'breed_id' => null,
            'shed_id' => null,
            'pond_id' => null,
            'tag_no' => null,
            'sex' => null,
            'dob' => null,
            'dam_id' => null,
            'started_on' => now()->subMonths(2)->toDateString(),
            'closed_on' => null,
            'status' => LivestockStatus::Running->value,
            'notes' => null,
            'created_by' => null,
        ];
    }

    public function individual(): static
    {
        return $this->state(fn (): array => [
            'tracking_mode' => TrackingMode::Individual->value,
            'sex' => 'female',
            'dob' => now()->subMonths(3)->toDateString(),
        ]);
    }

    public function pondCycle(): static
    {
        return $this->state(fn (): array => [
            'tracking_mode' => TrackingMode::PondCycle->value,
            'species_id' => null,
        ]);
    }
}
