<?php

namespace App\Actions\Livestock;

use App\Enums\LivestockStatus;
use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\UnitEvent;
use App\Services\Accounting\UnitQuantityService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RecordUnitEvent
{
    public function __construct(private readonly UnitQuantityService $quantity)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(LivestockUnit $unit, array $data): UnitEvent
    {
        return DB::transaction(function () use ($unit, $data): UnitEvent {
            $lockedUnit = LivestockUnit::query()
                ->whereKey($unit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $type = UnitEventType::from((string) $data['type']);

            if ($type === UnitEventType::Birth) {
                return $this->recordBirth($lockedUnit, $data);
            }

            $quantity = isset($data['quantity']) && $data['quantity'] !== ''
                ? (string) $data['quantity']
                : null;

            $this->quantity->assertOutflowAllowed($lockedUnit, $type, $quantity);

            $event = UnitEvent::create([
                'livestock_unit_id' => $lockedUnit->getKey(),
                'type' => $type->value,
                'occurred_on' => $data['occurred_on'],
                'quantity' => $quantity,
                'amount' => $data['amount'] ?? '0.00',
                'transport_cost' => $data['transport_cost'] ?? '0.00',
                'supplier_id' => $data['supplier_id'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'from_shed_id' => $data['from_shed_id'] ?? null,
                'to_shed_id' => $data['to_shed_id'] ?? null,
                'from_pond_id' => $data['from_pond_id'] ?? null,
                'to_pond_id' => $data['to_pond_id'] ?? null,
                'cause' => $data['cause'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            AuditLogger::log(
                'unit_events.created',
                $event,
                [],
                $this->auditPayload($event),
            );

            if ($type === UnitEventType::Sale) {
                $oldStatus = $lockedUnit->status->value;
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

            return $event;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recordBirth(LivestockUnit $dam, array $data): UnitEvent
    {
        $child = LivestockUnit::create([
            'code' => $data['child_code'] ?? $this->generateChildCode(),
            'tracking_mode' => $dam->tracking_mode->value,
            'species_id' => $dam->species_id,
            'breed_id' => $dam->breed_id,
            'shed_id' => $dam->shed_id,
            'pond_id' => $dam->pond_id,
            'tag_no' => $data['child_tag_no'] ?? null,
            'sex' => $data['child_sex'] ?? null,
            'dob' => $data['occurred_on'],
            'dam_id' => $dam->getKey(),
            'started_on' => $data['occurred_on'],
            'closed_on' => null,
            'status' => LivestockStatus::Running->value,
            'notes' => null,
            'created_by' => auth()->id(),
        ]);

        $event = UnitEvent::create([
            'livestock_unit_id' => $child->getKey(),
            'type' => UnitEventType::Birth->value,
            'occurred_on' => $data['occurred_on'],
            'quantity' => $data['quantity'],
            'amount' => '0.00',
            'transport_cost' => '0.00',
            'weight_kg' => $data['child_weight_kg'] ?? ($data['weight_kg'] ?? null),
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        AuditLogger::log(
            'livestock_units.created',
            $child,
            [],
            array_merge($this->auditPayload($child), ['dam_id' => $dam->getKey()]),
        );

        AuditLogger::log(
            'unit_events.created',
            $event,
            [],
            $this->auditPayload($event),
        );

        return $event;
    }

    private function generateChildCode(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'BIR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            if (! LivestockUnit::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw ValidationException::withMessages([
            'child_code' => __('admin.livestock.errors.child_code_generation_failed'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
