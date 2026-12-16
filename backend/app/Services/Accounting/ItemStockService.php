<?php

namespace App\Services\Accounting;

use App\Enums\ItemStockMovementType;
use App\Models\Item;
use App\Models\ItemStockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * R2/R3/R4: append-only item stock ledger. Balances live only in the running
 * columns of the latest movement, written inside the caller's transaction.
 */
final class ItemStockService
{
    public function __construct(private readonly WeightedAverageCost $averageCost) {}

    public function latestMovement(Item $item, bool $lock = false): ?ItemStockMovement
    {
        $query = ItemStockMovement::query()
            ->where('item_id', $item->getKey())
            ->orderByDesc('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function currentQuantity(Item $item): string
    {
        return $this->latestMovement($item)?->running_qty ?? '0.000';
    }

    public function currentAverageCost(Item $item): string
    {
        return $this->latestMovement($item)?->running_avg_cost ?? '0.0000';
    }

    /**
     * @param  Collection<int, Item>  $items
     * @return array<int, array{quantity: string, average_cost: string, is_low: bool}>
     */
    public function snapshots(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        $latestIds = ItemStockMovement::query()
            ->selectRaw('MAX(id)')
            ->whereIn('item_id', $items->modelKeys())
            ->groupBy('item_id');

        $latest = ItemStockMovement::query()
            ->whereIn('id', $latestIds)
            ->get()
            ->keyBy('item_id');

        $snapshots = [];

        foreach ($items as $item) {
            $movement = $latest->get($item->getKey());
            $quantity = $movement?->running_qty ?? '0.000';

            $snapshots[(int) $item->getKey()] = [
                'quantity' => $quantity,
                'average_cost' => $movement?->running_avg_cost ?? '0.0000',
                'is_low' => bccomp($quantity, (string) $item->reorder_level, MoneyMath::QUANTITY_SCALE) <= 0,
            ];
        }

        return $snapshots;
    }

    public function recordInflow(
        Item $item,
        string $quantity,
        string $unitCost,
        string $movedOn,
        Model $reference,
    ): ItemStockMovement {
        if (bccomp($quantity, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
            throw new InvalidArgumentException('Inflow quantity must be greater than zero.');
        }

        $lockedItem = Item::query()
            ->whereKey($item->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $latest = $this->latestMovement($lockedItem, true);
        $oldQuantity = $latest?->running_qty ?? '0.000';
        $oldAverageCost = $latest?->running_avg_cost ?? '0.0000';

        return ItemStockMovement::create([
            'item_id' => $lockedItem->getKey(),
            'type' => ItemStockMovementType::Purchase->value,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'running_qty' => MoneyMath::add($oldQuantity, $quantity, MoneyMath::QUANTITY_SCALE),
            'running_avg_cost' => $this->averageCost->newAverageCost(
                $oldQuantity,
                $oldAverageCost,
                $quantity,
                $unitCost,
            ),
            'moved_on' => $movedOn,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
        ]);
    }

    /**
     * R4: consumption cost = qty x current average, snapshotted by the caller.
     *
     * @return array{movement: ItemStockMovement, quantity: string, unit_cost: string, total_cost: string, remaining_quantity: string}
     */
    public function consume(
        Item $item,
        string $quantity,
        string $movedOn,
        Model $reference,
        ItemStockMovementType $type = ItemStockMovementType::Feeding,
    ): array {
        if (bccomp($quantity, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
            throw new InvalidArgumentException('Consumption quantity must be greater than zero.');
        }

        $lockedItem = Item::query()
            ->whereKey($item->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $latest = $this->latestMovement($lockedItem, true);
        $available = $latest?->running_qty ?? '0.000';

        if (bccomp($quantity, $available, MoneyMath::QUANTITY_SCALE) > 0) {
            throw ValidationException::withMessages([
                'quantity' => __('admin.stock.errors.insufficient_stock', [
                    'item' => $lockedItem->name_en,
                    'available' => $available,
                    'requested' => $quantity,
                ]),
            ]);
        }

        $unitCost = $latest?->running_avg_cost ?? '0.0000';
        $totalCost = MoneyMath::money(MoneyMath::mul($quantity, $unitCost, 8));
        $remaining = MoneyMath::sub($available, $quantity, MoneyMath::QUANTITY_SCALE);

        $movement = ItemStockMovement::create([
            'item_id' => $lockedItem->getKey(),
            'type' => $type->value,
            'quantity' => '-'.$quantity,
            'unit_cost' => $unitCost,
            'running_qty' => $remaining,
            'running_avg_cost' => $unitCost,
            'moved_on' => $movedOn,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
        ]);

        return [
            'movement' => $movement,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'remaining_quantity' => $remaining,
        ];
    }

    /**
     * R22: reverse a consumption (feeding/treatment) while preserving any
     * later movements. Stock comes back at the current average cost.
     */
    public function recordConsumptionReversal(
        Item $item,
        ItemStockMovement $movement,
        string $movedOn,
        Model $reference,
    ): ItemStockMovement {
        $lockedItem = Item::query()
            ->whereKey($item->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $original = ItemStockMovement::query()
            ->whereKey($movement->getKey())
            ->where('item_id', $lockedItem->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $latest = $this->latestMovement($lockedItem, true);
        $reversalQuantity = MoneyMath::sub('0', (string) $original->quantity, MoneyMath::QUANTITY_SCALE);
        $currentQuantity = $latest?->running_qty ?? '0.000';
        $currentAverage = $latest?->running_avg_cost ?? (string) $original->unit_cost;

        return ItemStockMovement::create([
            'item_id' => $lockedItem->getKey(),
            'type' => ItemStockMovementType::Reversal->value,
            'quantity' => $reversalQuantity,
            'unit_cost' => $original->unit_cost,
            'running_qty' => MoneyMath::add($currentQuantity, $reversalQuantity, MoneyMath::QUANTITY_SCALE),
            'running_avg_cost' => $currentAverage,
            'moved_on' => $movedOn,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
        ]);
    }

    /**
     * R22: a void writes a reversing row that restores the state before the
     * original movement. The original row is never edited or deleted.
     */
    public function recordReversal(
        Item $item,
        ItemStockMovement $movement,
        string $movedOn,
        Model $reference,
    ): ItemStockMovement {
        $lockedItem = Item::query()
            ->whereKey($item->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $previous = ItemStockMovement::query()
            ->where('item_id', $lockedItem->getKey())
            ->where('id', '<', $movement->getKey())
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        return ItemStockMovement::create([
            'item_id' => $lockedItem->getKey(),
            'type' => ItemStockMovementType::Reversal->value,
            'quantity' => '-'.(string) $movement->quantity,
            'unit_cost' => $movement->unit_cost,
            'running_qty' => $previous?->running_qty ?? '0.000',
            'running_avg_cost' => $previous?->running_avg_cost ?? '0.0000',
            'moved_on' => $movedOn,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
        ]);
    }
}
