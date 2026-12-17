<?php

namespace App\Services\Reports;

use App\Enums\ItemType;
use App\Models\Feeding;
use App\Models\Treatment;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 feed/medicine usage: groups active feedings and treatments by item.
 * Cost columns are only produced when the viewer has reports.profit.
 */
final class FeedMedicineUsageReportService
{
    public function __construct(private readonly UnitSectorService $sectors) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   totals: array<string, string>,
     *   include_costs: bool
     * }
     */
    public function report(ReportFilters $filters, bool $includeCosts): array
    {
        $allowedUnitIds = $this->sectors->allowedUnitIds($filters);

        if ($allowedUnitIds === []) {
            return [
                'rows' => [],
                'totals' => $includeCosts
                    ? ['quantity' => '0.000', 'total_cost' => '0.00']
                    : ['quantity' => '0.000'],
                'include_costs' => $includeCosts,
            ];
        }

        $itemType = $filters->itemType;

        $feedings = Feeding::query()
            ->with(['item' => fn ($query) => $query->select([
                'id', 'type', 'name_bn', 'name_en', 'unit', 'reorder_level', 'default_withdrawal_days', 'is_active',
            ])])
            ->whereNull('voided_at')
            ->when($allowedUnitIds !== null, fn (Builder $query) => $query->whereIn('livestock_unit_id', $allowedUnitIds))
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('fed_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('fed_on', '<=', $filters->dateTo))
            ->when($itemType !== null, function (Builder $query) use ($itemType): void {
                $query->whereHas('item', fn (Builder $item) => $item->where('type', $itemType->value));
            })
            ->get(['item_id', 'quantity', 'total_cost']);

        $treatments = Treatment::query()
            ->with(['item' => fn ($query) => $query->select([
                'id', 'type', 'name_bn', 'name_en', 'unit', 'reorder_level', 'default_withdrawal_days', 'is_active',
            ])])
            ->whereNull('voided_at')
            ->when($allowedUnitIds !== null, fn (Builder $query) => $query->whereIn('livestock_unit_id', $allowedUnitIds))
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('given_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('given_on', '<=', $filters->dateTo))
            ->when($itemType !== null, function (Builder $query) use ($itemType): void {
                $query->whereHas('item', fn (Builder $item) => $item->where('type', $itemType->value));
            })
            ->get(['item_id', 'quantity', 'total_cost']);

        $map = [];
        $locale = app()->getLocale();

        foreach ([$feedings, $treatments] as $collection) {
            foreach ($collection as $row) {
                $item = $row->item;

                if ($item === null) {
                    continue;
                }

                $itemId = (int) $item->getKey();

                if (! isset($map[$itemId])) {
                    $type = $item->type instanceof ItemType ? $item->type : ItemType::from((string) $item->type);

                    $map[$itemId] = [
                        'item_id' => $itemId,
                        'name' => $locale === 'bn' ? $item->name_bn : $item->name_en,
                        'type' => $type->value,
                        'type_label' => $type->label(),
                        'unit_label' => $item->unit?->label() ?? (string) $item->unit,
                        'quantity' => '0.000',
                    ];

                    if ($includeCosts) {
                        $map[$itemId]['total_cost'] = '0.00';
                    }
                }

                $map[$itemId]['quantity'] = MoneyMath::add(
                    $map[$itemId]['quantity'],
                    (string) $row->quantity,
                    MoneyMath::QUANTITY_SCALE,
                );

                if ($includeCosts) {
                    $map[$itemId]['total_cost'] = MoneyMath::add(
                        $map[$itemId]['total_cost'],
                        (string) $row->total_cost,
                        MoneyMath::MONEY_SCALE,
                    );
                }
            }
        }

        uasort($map, static function (array $left, array $right): int {
            return [$left['type'], $left['name']] <=> [$right['type'], $right['name']];
        });

        $rows = array_values($map);
        $totals = ['quantity' => '0.000'];

        if ($includeCosts) {
            $totals['total_cost'] = '0.00';
        }

        foreach ($rows as $row) {
            $totals['quantity'] = MoneyMath::add($totals['quantity'], (string) $row['quantity'], MoneyMath::QUANTITY_SCALE);

            if ($includeCosts) {
                $totals['total_cost'] = MoneyMath::add(
                    $totals['total_cost'],
                    (string) $row['total_cost'],
                    MoneyMath::MONEY_SCALE,
                );
            }
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'include_costs' => $includeCosts,
        ];
    }
}
