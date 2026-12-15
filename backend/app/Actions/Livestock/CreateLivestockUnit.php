<?php

namespace App\Actions\Livestock;

use App\Enums\LivestockStatus;
use App\Enums\TrackingMode;
use App\Models\LivestockUnit;
use App\Models\UnitStocking;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class CreateLivestockUnit
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): LivestockUnit
    {
        return DB::transaction(function () use ($data): LivestockUnit {
            $mode = TrackingMode::from((string) $data['tracking_mode']);

            $unit = LivestockUnit::create([
                'code' => $data['code'],
                'tracking_mode' => $mode->value,
                'species_id' => $data['species_id'] ?? null,
                'breed_id' => $data['breed_id'] ?? null,
                'shed_id' => $data['shed_id'] ?? null,
                'pond_id' => $data['pond_id'] ?? null,
                'tag_no' => $data['tag_no'] ?? null,
                'sex' => $data['sex'] ?? null,
                'dob' => $data['dob'] ?? null,
                'dam_id' => $data['dam_id'] ?? null,
                'started_on' => $data['started_on'],
                'closed_on' => null,
                'status' => LivestockStatus::Running->value,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $stockings = [];

            if ($mode === TrackingMode::PondCycle) {
                foreach ($data['stockings'] ?? [] as $row) {
                    $stocking = UnitStocking::create([
                        'livestock_unit_id' => $unit->getKey(),
                        'species_id' => $row['species_id'],
                        'quantity' => (int) $row['quantity'],
                        'avg_weight_g' => $row['avg_weight_g'] ?? null,
                        'stocked_on' => $row['stocked_on'],
                    ]);

                    $stockings[] = $this->auditPayload($stocking);
                }
            }

            AuditLogger::log(
                'livestock_units.created',
                $unit,
                [],
                array_merge($this->auditPayload($unit), ['stockings' => $stockings]),
            );

            return $unit;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
