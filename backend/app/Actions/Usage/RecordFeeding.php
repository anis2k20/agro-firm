<?php

namespace App\Actions\Usage;

use App\Enums\ItemStockMovementType;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Services\Accounting\ItemStockService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class RecordFeeding
{
    public function __construct(private readonly ItemStockService $stock) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Feeding
    {
        return DB::transaction(function () use ($data): Feeding {
            $unit = LivestockUnit::query()
                ->whereKey($data['livestock_unit_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $item = Item::query()->whereKey($data['item_id'])->firstOrFail();

            $feeding = Feeding::create([
                'livestock_unit_id' => $unit->getKey(),
                'item_id' => $item->getKey(),
                'fed_on' => $data['fed_on'],
                'quantity' => (string) $data['quantity'],
                'unit_cost' => '0.0000',
                'total_cost' => '0.00',
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $consumption = $this->stock->consume(
                $item,
                (string) $data['quantity'],
                (string) $data['fed_on'],
                $feeding,
                ItemStockMovementType::Feeding,
            );

            $feeding->unit_cost = $consumption['unit_cost'];
            $feeding->total_cost = $consumption['total_cost'];
            $feeding->save();

            AuditLogger::log(
                'feedings.created',
                $feeding,
                [],
                $this->auditPayload($feeding),
            );

            return $feeding;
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
