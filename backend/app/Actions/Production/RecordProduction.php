<?php

namespace App\Actions\Production;

use App\Enums\StockMode;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Production;
use App\Services\Accounting\LotService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordProduction
{
    public function __construct(private readonly LotService $lots) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Production
    {
        return DB::transaction(function () use ($data): Production {
            $unit = LivestockUnit::query()
                ->whereKey($data['livestock_unit_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->stock_mode !== StockMode::Lot) {
                throw ValidationException::withMessages([
                    'product_id' => __('admin.productions.errors.lot_product_required'),
                ]);
            }

            $producedOn = (string) $data['produced_on'];
            $quantity = (string) $data['quantity'];

            $production = Production::create([
                'livestock_unit_id' => $unit->getKey(),
                'product_id' => $product->getKey(),
                'produced_on' => $producedOn,
                'quantity' => $quantity,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->lots->createForProduction(
                $product,
                (int) $unit->getKey(),
                $production,
                $quantity,
                $producedOn,
            );

            AuditLogger::log(
                'productions.created',
                $production,
                [],
                $this->auditPayload($production),
            );

            return $production;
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
