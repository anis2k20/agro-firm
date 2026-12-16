<?php

namespace App\Actions\Usage;

use App\Enums\ItemStockMovementType;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Treatment;
use App\Services\Accounting\ItemStockService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class RecordTreatment
{
    public function __construct(private readonly ItemStockService $stock) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Treatment
    {
        return DB::transaction(function () use ($data): Treatment {
            $unit = LivestockUnit::query()
                ->whereKey($data['livestock_unit_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $item = Item::query()->whereKey($data['item_id'])->firstOrFail();

            $withdrawalAppliesTo = $data['withdrawal_applies_to'] ?? null;
            if (is_array($withdrawalAppliesTo)) {
                $withdrawalAppliesTo = array_values($withdrawalAppliesTo);
                sort($withdrawalAppliesTo);
            }

            $treatment = Treatment::create([
                'livestock_unit_id' => $unit->getKey(),
                'item_id' => $item->getKey(),
                'kind' => $data['kind'],
                'given_on' => $data['given_on'],
                'dose_text' => $data['dose_text'],
                'quantity' => (string) $data['quantity'],
                'unit_cost' => '0.0000',
                'total_cost' => '0.00',
                'withdrawal_until' => $data['withdrawal_until'] ?? null,
                'withdrawal_applies_to' => $withdrawalAppliesTo,
                'next_due_on' => $data['next_due_on'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $consumption = $this->stock->consume(
                $item,
                (string) $data['quantity'],
                (string) $data['given_on'],
                $treatment,
                ItemStockMovementType::Treatment,
            );

            $treatment->unit_cost = $consumption['unit_cost'];
            $treatment->total_cost = $consumption['total_cost'];
            $treatment->save();

            AuditLogger::log(
                'treatments.created',
                $treatment,
                [],
                $this->auditPayload($treatment),
            );

            return $treatment;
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
