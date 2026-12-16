<?php

namespace App\Services\Accounting;

use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Production;

/**
 * R2: product_lots rows are append-only stock. `quantity_remaining` is a cached
 * column written only by this service, inside the owning transaction.
 */
final class LotService
{
    /**
     * R8: a production creates one lot in the product's base unit.
     */
    public function createForProduction(
        Product $product,
        int $livestockUnitId,
        Production $production,
        string $quantity,
        string $producedOn,
    ): ProductLot {
        $quantity = $this->normalize($quantity);

        return ProductLot::create([
            'product_id' => $product->getKey(),
            'livestock_unit_id' => $livestockUnitId,
            'production_id' => $production->getKey(),
            'produced_on' => $producedOn,
            'quantity_in' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }

    /**
     * A lot is untouched while no stock has been taken out of it.
     */
    public function isUntouched(ProductLot $lot): bool
    {
        return bccomp(
            (string) $lot->quantity_remaining,
            (string) $lot->quantity_in,
            MoneyMath::QUANTITY_SCALE,
        ) === 0;
    }

    /**
     * R22: voiding a production reverses its stock movement. The lot row is kept
     * (append-only) and its remaining quantity is set to zero.
     */
    public function reverse(ProductLot $lot): ProductLot
    {
        $lot->quantity_remaining = '0.000';
        $lot->save();

        return $lot;
    }

    private function normalize(string $quantity): string
    {
        return bcadd($quantity, '0', MoneyMath::QUANTITY_SCALE);
    }
}
