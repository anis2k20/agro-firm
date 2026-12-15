<?php

namespace App\Actions\Livestock;

use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\UnitEvent;
use App\Services\Accounting\UnitQuantityService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VoidUnitEvent
{
    public function __construct(private readonly UnitQuantityService $quantity)
    {
    }

    public function handle(LivestockUnit $unit, UnitEvent $event, string $reason): UnitEvent
    {
        return DB::transaction(function () use ($unit, $event, $reason): UnitEvent {
            $lockedUnit = LivestockUnit::query()
                ->whereKey($unit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedEvent = UnitEvent::query()
                ->whereKey($event->getKey())
                ->where('livestock_unit_id', $lockedUnit->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedEvent === null) {
                throw (new ModelNotFoundException)->setModel(UnitEvent::class, [$event->getKey()]);
            }

            if ($lockedEvent->voided_at !== null) {
                throw ValidationException::withMessages([
                    'void_reason' => __('admin.livestock.errors.event_already_voided'),
                ]);
            }

            $oldValues = $this->auditPayload($lockedEvent);
            $oldStatus = $lockedUnit->status->value;

            $lockedEvent->voided_at = now();
            $lockedEvent->void_reason = $reason;
            $lockedEvent->voided_by = auth()->id();
            $lockedEvent->save();

            AuditLogger::log(
                'unit_events.voided',
                $lockedEvent,
                $oldValues,
                $this->auditPayload($lockedEvent),
            );

            if ($lockedEvent->type === UnitEventType::Sale) {
                $newStatus = $this->quantity->syncStatus($lockedUnit);

                if ($oldStatus !== $newStatus->value) {
                    AuditLogger::log(
                        'livestock_units.status_changed',
                        $lockedUnit,
                        ['status' => $oldStatus],
                        ['status' => $newStatus->value],
                    );
                }
            }

            return $lockedEvent;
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
