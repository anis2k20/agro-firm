<?php

namespace Database\Factories;

use App\Models\Pond;
use App\Models\WaterLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaterLog>
 */
class WaterLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pond_id' => Pond::factory(),
            'livestock_unit_id' => null,
            'logged_on' => now()->toDateString(),
            'ph' => '7.20',
            'temperature_c' => '26.5',
            'dissolved_oxygen' => '5.50',
            'notes' => null,
            'created_by' => null,
        ];
    }
}
