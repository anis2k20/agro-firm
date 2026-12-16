<?php

namespace Database\Factories;

use App\Enums\TreatmentKind;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Treatment>
 */
class TreatmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'livestock_unit_id' => LivestockUnit::factory(),
            'item_id' => Item::factory(),
            'kind' => TreatmentKind::Treatment->value,
            'given_on' => now()->toDateString(),
            'dose_text' => '5 ml per litre',
            'quantity' => '1.000',
            'unit_cost' => '0.0000',
            'total_cost' => '0.00',
            'withdrawal_until' => null,
            'withdrawal_applies_to' => null,
            'next_due_on' => null,
            'notes' => null,
            'voided_at' => null,
            'void_reason' => null,
            'voided_by' => null,
            'created_by' => null,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (): array => [
            'voided_at' => now(),
            'void_reason' => 'Test void',
        ]);
    }
}
