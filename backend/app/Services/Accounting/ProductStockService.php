<?php

namespace App\Services\Accounting;

use App\Enums\LivestockStatus;
use App\Enums\ProductKind;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\ProductLot;
use Illuminate\Support\Collection;

/**
 * Current sellable quantity per product: remaining FIFO lots for lot products
 * and live head counts of matching species category for direct products.
 */
final class ProductStockService
{
    public function __construct(private readonly UnitQuantityService $quantities) {}

    /**
     * @param  Collection<int, Product>  $products
     * @return array<int, string> product id => quantity (3 dp)
     */
    public function availableQuantities(Collection $products): array
    {
        $result = [];

        foreach ($products as $product) {
            $result[(int) $product->getKey()] = '0.000';
        }

        $lotIds = $products
            ->filter(function (Product $product): bool {
                $mode = $product->stock_mode instanceof StockMode
                    ? $product->stock_mode
                    : StockMode::from((string) $product->stock_mode);

                return $mode === StockMode::Lot;
            })
            ->map(fn (Product $product): int => (int) $product->getKey())
            ->values()
            ->all();

        if ($lotIds !== []) {
            $lots = ProductLot::query()
                ->whereIn('product_id', $lotIds)
                ->where('quantity_remaining', '>', 0)
                ->get(['product_id', 'quantity_remaining']);

            foreach ($lots as $lot) {
                $id = (int) $lot->product_id;
                $result[$id] = MoneyMath::add(
                    $result[$id] ?? '0.000',
                    (string) $lot->quantity_remaining,
                    MoneyMath::QUANTITY_SCALE,
                );
            }
        }

        $categoryTotals = [];

        foreach ($products as $product) {
            $mode = $product->stock_mode instanceof StockMode
                ? $product->stock_mode
                : StockMode::from((string) $product->stock_mode);

            if ($mode !== StockMode::Direct) {
                continue;
            }

            $kind = $product->kind instanceof ProductKind
                ? $product->kind
                : ProductKind::from((string) $product->kind);
            $category = $this->categoryForKind($kind);

            if ($category === null) {
                continue;
            }

            if (! array_key_exists($category->value, $categoryTotals)) {
                $total = '0.000';
                $units = LivestockUnit::query()
                    ->where('status', '!=', LivestockStatus::Closed->value)
                    ->whereHas('species', fn ($query) => $query->where('category', $category->value))
                    ->get();

                foreach ($units as $unit) {
                    $total = MoneyMath::add(
                        $total,
                        $this->quantities->currentQuantity($unit),
                        MoneyMath::QUANTITY_SCALE,
                    );
                }

                $categoryTotals[$category->value] = $total;
            }

            $result[(int) $product->getKey()] = $categoryTotals[$category->value];
        }

        return $result;
    }

    private function categoryForKind(ProductKind $kind): ?SpeciesCategory
    {
        return match ($kind) {
            ProductKind::Bird => SpeciesCategory::Poultry,
            ProductKind::Duck => SpeciesCategory::Waterfowl,
            ProductKind::Goat => SpeciesCategory::Goat,
            ProductKind::Cow => SpeciesCategory::Cattle,
            ProductKind::Fish => SpeciesCategory::Fish,
            default => null,
        };
    }
}
