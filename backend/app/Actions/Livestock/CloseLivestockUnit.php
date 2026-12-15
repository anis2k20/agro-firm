<?php

namespace App\Actions\Livestock;

use App\Enums\LivestockStatus;
use App\Models\LivestockUnit;
use App\Services\Accounting\UnitQuantityService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CloseLivestockUnit
{
    public function __construct(private readonly UnitQuantityService $quantity)
    {
    }

    public function handle(LivestockUnit $unit, bool $confirm): LivestockUnit
    {
        return DB::transaction(function () use ($unit, $confirm): LivestockUnit {
            $lockedUnit = LivestockUnit::query()
                ->whereKey($unit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedUnit->status === LivestockStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => __('admin.livestock.errors.already_closed'),
                ]);
            }

            $currentQuantity = $this->quantity->currentQuantity($lockedUnit);

            if (bccomp($currentQuantity, '0', 3) !== 0 && ! $confirm) {
                throw ValidationException::withMessages([
                    'confirm' => __('admin.livestock.errors.close_needs_confirm'),
                ]);
            }

            $oldValues = $this->auditPayload($lockedUnit);

            $lockedUnit->status = LivestockStatus::Closed;
            $lockedUnit->closed_on = now()->toDateString();
            $lockedUnit->save();

            AuditLogger::log(
                'livestock_units.closed',
                $lockedUnit,
                $oldValues,
                $this->auditPayload($lockedUnit),
            );

            return $lockedUnit;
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
