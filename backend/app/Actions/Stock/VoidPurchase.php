<?php

namespace App\Actions\Stock;

use App\Enums\ItemStockMovementType;
use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Services\Accounting\ItemStockService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VoidPurchase
{
    public function __construct(private readonly ItemStockService $stock) {}

    public function handle(Purchase $purchase, string $reason): Purchase
    {
        return DB::transaction(function () use ($purchase, $reason): Purchase {
            $lockedPurchase = Purchase::query()
                ->whereKey($purchase->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->voided_at !== null) {
                throw ValidationException::withMessages([
                    'void_reason' => __('admin.purchases.errors.already_voided'),
                ]);
            }

            $lines = PurchaseItem::query()
                ->where('purchase_id', $lockedPurchase->getKey())
                ->orderBy('item_id')
                ->get();

            $itemIds = $lines->pluck('item_id')->unique()->sort()->values()->all();

            /** @var Collection<int, Item> $items */
            $items = Item::query()
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $oldValues = $this->auditPayload($lockedPurchase);

            foreach ($lines as $line) {
                /** @var Item $item */
                $item = $items->get($line->item_id);

                $movement = ItemStockMovement::query()
                    ->where('item_id', $line->item_id)
                    ->where('type', ItemStockMovementType::Purchase->value)
                    ->where('reference_type', $lockedPurchase->getMorphClass())
                    ->where('reference_id', $lockedPurchase->getKey())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->firstOrFail();

                $laterMovement = ItemStockMovement::query()
                    ->where('item_id', $line->item_id)
                    ->where('id', '>', $movement->getKey())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first(['id']);

                if ($laterMovement !== null) {
                    throw ValidationException::withMessages([
                        'void_reason' => __('admin.purchases.errors.later_movement', [
                            'item' => $item->name_en,
                        ]),
                    ]);
                }

                $this->stock->recordReversal(
                    $item,
                    $movement,
                    now()->toDateString(),
                    $lockedPurchase,
                );
            }

            $lockedPurchase->voided_at = now();
            $lockedPurchase->void_reason = $reason;
            $lockedPurchase->voided_by = auth()->id();
            $lockedPurchase->save();

            AuditLogger::log(
                'purchases.voided',
                $lockedPurchase,
                $oldValues,
                $this->auditPayload($lockedPurchase),
            );

            return $lockedPurchase;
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
