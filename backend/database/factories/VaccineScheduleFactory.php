<?php

namespace Database\Factories;

use App\Enums\VaccineScheduleStatus;
use App\Models\LivestockUnit;
use App\Models\VaccineSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VaccineSchedule>
 */
class VaccineScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'livestock_unit_id' => LivestockUnit::factory(),
            'item_id' => null,
            'title' => 'Newcastle vaccine',
            'due_on' => now()->addDays(2)->toDateString(),
            'status' => VaccineScheduleStatus::Pending->value,
            'treatment_id' => null,
            'created_by' => null,
        ];
    }
}
