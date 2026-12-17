<?php

namespace App\Services\Reports;

use App\Enums\ProductKind;
use App\Models\Item;
use App\Models\ProductLot;
use App\Services\Accounting\ItemStockService;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 stock report: current item stock snapshot plus remaining product
 * lot quantities grouped by product. Average cost is only exposed to roles
 * with reports.profit.
 */
final class StockReportService
{
    public function __construct(
        private readonly ItemStockService $stock,
        private readonly UnitSectorService $sectors,
    ) {}

    /**
     * @return array{
     *   items: list<array<string, mixed>>,
     *   product_lots: list<array<string, mixed>>,
     *   low_stock_count: int,
     *   include_costs: bool
     * }
     */
    public function report(ReportFilters $filters, bool $includeCosts): array
    {
        $items = Item::query()
            ->when($filters->itemType !== null, fn (Builder $query) => $query->where('type', $filters->itemType->value))
            ->orderBy('name_en')
            ->orderBy('id')
            ->get();

        $snapshots = $this->stock->snapshots($items);
        $lowStockCount = 0;
        $itemRows = [];
        $locale = app()->getLocale();

        foreach ($items as $item) {
            $id = (int) $item->getKey();
            $snapshot = $snapshots[$id] ?? [
                'quantity' => '0.000',
                'average_cost' => '0.0000',
                'is_low' => true,
            ];

            if ($snapshot['is_low']) {
                $lowStockCount++;
            }

            $row = [
                'id' => $id,
                'name' => $locale === 'bn' ? $item->name_bn : $item->name_en,
                'type' => $item->type->value,
                'type_label' => $item->type->label(),
                'unit_label' => $item->unit?->label() ?? (string) $item->unit,
                'quantity' => $snapshot['quantity'],
                'is_low' => (bool) $snapshot['is_low'],
            ];

            if ($includeCosts) {
                $row['average_cost'] = $snapshot['average_cost'];
            }

            $itemRows[] = $row;
        }

        $allowedUnitIds = $this->sectors->allowedUnitIds($filters);
        $productLots = [];

        if ($allowedUnitIds !== []) {
            $lotRows = ProductLot::query()
                ->with(['product:id,name_bn,name_en,kind,base_unit'])
                ->when($filters->productId !== null, fn (Builder $query) => $query->where('product_id', $filters->productId))
                ->when($allowedUnitIds !== null, fn (Builder $query) => $query->whereIn('livestock_unit_id', $allowedUnitIds))
                ->get(['product_id', 'quantity_remaining', 'livestock_unit_id']);

            $lotMap = [];

            foreach ($lotRows as $lot) {
                $product = $lot->product;

                if ($product === null) {
                    continue;
                }

                $productId = (int) $product->getKey();

                if (! isset($lotMap[$productId])) {
                    $kind = $product->kind instanceof ProductKind ? $product->kind : ProductKind::from((string) $product->kind);
                    $lotMap[$productId] = [
                        'product_id' => $productId,
                        'name' => $locale === 'bn' ? $product->name_bn : $product->name_en,
                        'kind_label' => $kind->label(),
                        'unit_label' => $product->base_unit?->label() ?? (string) $product->base_unit,
                        'quantity_remaining' => '0.000',
                    ];
                }

                $lotMap[$productId]['quantity_remaining'] = MoneyMath::add(
                    $lotMap[$productId]['quantity_remaining'],
                    (string) $lot->quantity_remaining,
                    MoneyMath::QUANTITY_SCALE,
                );
            }

            usort($lotMap, static fn (array $left, array $right): int => $left['name'] <=> $right['name']);
            $productLots = array_values($lotMap);
        }

        return [
            'items' => $itemRows,
            'product_lots' => $productLots,
            'low_stock_count' => $lowStockCount,
            'include_costs' => $includeCosts,
        ];
    }
}
