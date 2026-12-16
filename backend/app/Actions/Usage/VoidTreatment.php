<?php

namespace App\Actions\Usage;

use App\Enums\ItemStockMovementType;
use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\Treatment;
use App\Services\Accounting\ItemStockService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VoidTreatment
{
    public function __construct(private readonly ItemStockService $stock) {}

    public function handle(Treatment $treatment, string $reason): Treatment
    {
        return DB::transaction(function () use ($treatment, $reason): Treatment {
            $locked = Treatment::query()
                ->whereKey($treatment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->voided_at !== null) {
                throw ValidationException::withMessages([
                    'void_reason' => __('admin.treatments.errors.already_voided'),
                ]);
            }

            $movement = ItemStockMovement::query()
                ->where('item_id', $locked->item_id)
                ->where('type', ItemStockMovementType::Treatment->value)
                ->where('reference_type', $locked->getMorphClass())
                ->where('reference_id', $locked->getKey())
                ->orderBy('id')
                ->firstOrFail();

            $item = Item::query()->whereKey($locked->item_id)->firstOrFail();
            $oldValues = $this->auditPayload($locked);

            $this->stock->recordConsumptionReversal(
                $item,
                $movement,
                now()->toDateString(),
                $locked,
            );

            $locked->voided_at = now();
            $locked->void_reason = $reason;
            $locked->voided_by = auth()->id();
            $locked->save();

            AuditLogger::log(
                'treatments.voided',
                $locked,
                $oldValues,
                $this->auditPayload($locked),
            );

            return $locked;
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
