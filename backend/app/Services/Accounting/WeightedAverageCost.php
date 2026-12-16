<?php

namespace App\Services\Accounting;

/**
 * R4: new_avg = (old_qty * old_avg + qty * unit_price) / (old_qty + qty), kept at 4 dp.
 */
final class WeightedAverageCost
{
    public function newAverageCost(
        string $oldQuantity,
        string $oldAverageCost,
        string $incomingQuantity,
        string $unitCost,
    ): string {
        $newQuantity = MoneyMath::add($oldQuantity, $incomingQuantity, MoneyMath::QUANTITY_SCALE);

        if (bccomp($newQuantity, '0', MoneyMath::QUANTITY_SCALE) === 0) {
            return '0.0000';
        }

        $oldValue = MoneyMath::mul($oldQuantity, $oldAverageCost, 8);
        $incomingValue = MoneyMath::mul($incomingQuantity, $unitCost, 8);
        $totalValue = MoneyMath::add($oldValue, $incomingValue, 8);

        return MoneyMath::round(
            MoneyMath::div($totalValue, $newQuantity, 8),
            MoneyMath::UNIT_COST_SCALE,
        );
    }
}
