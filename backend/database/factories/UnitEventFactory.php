<?php

namespace Database\Factories;

use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\UnitEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitEvent>
 */
class UnitEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'livestock_unit_id' => LivestockUnit::factory(),
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => now()->toDateString(),
            'quantity' => '10.000',
            'amount' => '0.00',
            'transport_cost' => '0.00',
            'supplier_id' => null,
            'weight_kg' => null,
            'from_shed_id' => null,
            'to_shed_id' => null,
            'from_pond_id' => null,
            'to_pond_id' => null,
            'cause' => null,
            'sale_item_id' => null,
            'notes' => null,
            'voided_at' => null,
            'void_reason' => null,
            'voided_by' => null,
            'created_by' => null,
        ];
    }
}
