<?php

namespace App\Services\Accounting;

use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Production;
use Illuminate\Validation\ValidationException;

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
     * R9: a lot-product sale consumes lots FIFO (oldest produced_on, then id).
     * The caller runs inside a transaction; rows are locked before the balance
     * is read so two parallel sales can never oversell the same lot.
     *
     * @return list<array{lot: ProductLot, quantity: string}>
     */
    public function takeFifo(Product $product, string $quantity, string $errorKey = 'items'): array
    {
        $remaining = bcadd($quantity, '0', MoneyMath::QUANTITY_SCALE);

        if (bccomp($remaining, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
            throw ValidationException::withMessages([
                $errorKey => __('admin.sales.errors.quantity_required'),
            ]);
        }

        $lots = ProductLot::query()
            ->where('product_id', $product->getKey())
            ->remaining()
            ->orderBy('produced_on')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $available = '0.000';

        foreach ($lots as $lot) {
            $available = MoneyMath::add(
                $available,
                (string) $lot->quantity_remaining,
                MoneyMath::QUANTITY_SCALE,
            );
        }

        if (bccomp($available, $remaining, MoneyMath::QUANTITY_SCALE) < 0) {
            $locale = app()->getLocale();

            throw ValidationException::withMessages([
                $errorKey => __('admin.sales.errors.insufficient_lot_stock', [
                    'product' => $locale === 'bn' ? $product->name_bn : $product->name_en,
                    'available' => $available,
                    'requested' => $remaining,
                ]),
            ]);
        }

        $slices = [];

        foreach ($lots as $lot) {
            if (bccomp($remaining, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
                break;
            }

            $lotRemaining = (string) $lot->quantity_remaining;
            $take = bccomp($lotRemaining, $remaining, MoneyMath::QUANTITY_SCALE) <= 0
                ? $lotRemaining
                : $remaining;

            if (bccomp($take, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
                continue;
            }

            $lot->quantity_remaining = MoneyMath::sub(
                $lotRemaining,
                $take,
                MoneyMath::QUANTITY_SCALE,
            );
            $lot->save();

            $slices[] = ['lot' => $lot, 'quantity' => $take];
            $remaining = MoneyMath::sub($remaining, $take, MoneyMath::QUANTITY_SCALE);
        }

        return $slices;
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

    /**
     * R16: restocking a cancelled sale or a returned line adds quantity back to
     * the lot cache. Callers hold the lot row lock inside the transaction.
     */
    public function restore(ProductLot $lot, string $quantity): ProductLot
    {
        $lot->quantity_remaining = MoneyMath::add(
            (string) $lot->quantity_remaining,
            $quantity,
            MoneyMath::QUANTITY_SCALE,
        );
        $lot->save();

        return $lot;
    }

    private function normalize(string $quantity): string
    {
        return bcadd($quantity, '0', MoneyMath::QUANTITY_SCALE);
    }
}
