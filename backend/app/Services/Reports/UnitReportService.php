<?php

namespace App\Services\Reports;

use App\Enums\LivestockStatus;
use App\Enums\UnitEventType;
use App\Models\Expense;
use App\Models\Feeding;
use App\Models\LivestockUnit;
use App\Models\SaleItemAllocation;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 unit report and R6/R7: revenue, attributed direct costs, allocated
 * shared costs, total cost and profit. Running/partially sold units expose
 * invested so far and revenue so far instead of a loss.
 */
final class UnitReportService
{
    public function __construct(
        private readonly UnitSectorService $sectors,
        private readonly SharedExpenseAllocator $sharedAllocator,
    ) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   totals: array<string, string>,
     *   shared: array{by_unit: array<int, string>, unallocated: string, allocated: string, total_shared: string}
     * }
     */
    public function report(ReportFilters $filters): array
    {
        $allowedUnitIds = $this->sectors->allowedUnitIds($filters);

        if ($allowedUnitIds === []) {
            return [
                'rows' => [],
                'totals' => $this->summarize([]),
                'shared' => $this->sharedAllocator->allocate($filters->dateFrom, $filters->dateTo),
            ];
        }

        $units = LivestockUnit::query()
            ->with(['species', 'stockings.species'])
            ->when($allowedUnitIds !== null, fn (Builder $query) => $query->whereIn('id', $allowedUnitIds))
            ->orderBy('started_on')
            ->orderBy('id')
            ->get();

        $unitIds = $units->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $shared = $this->sharedAllocator->allocate($filters->dateFrom, $filters->dateTo);

        if ($unitIds === []) {
            return [
                'rows' => [],
                'totals' => $this->summarize([]),
                'shared' => $shared,
            ];
        }

        $purchase = $this->emptyBucket($unitIds);
        $transport = $this->emptyBucket($unitIds);

        $purchaseEvents = UnitEvent::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->where('type', UnitEventType::Purchase->value)
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('occurred_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('occurred_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'amount', 'transport_cost']);

        foreach ($purchaseEvents as $event) {
            $id = (int) $event->livestock_unit_id;
            $purchase[$id] = MoneyMath::add($purchase[$id], (string) $event->amount, MoneyMath::MONEY_SCALE);
            $transport[$id] = MoneyMath::add($transport[$id], (string) $event->transport_cost, MoneyMath::MONEY_SCALE);
        }

        $feeding = $this->emptyBucket($unitIds);
        $feedingRows = Feeding::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('fed_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('fed_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'total_cost']);

        foreach ($feedingRows as $row) {
            $id = (int) $row->livestock_unit_id;
            $feeding[$id] = MoneyMath::add($feeding[$id], (string) $row->total_cost, MoneyMath::MONEY_SCALE);
        }

        $treatment = $this->emptyBucket($unitIds);
        $treatmentRows = Treatment::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('given_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('given_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'total_cost']);

        foreach ($treatmentRows as $row) {
            $id = (int) $row->livestock_unit_id;
            $treatment[$id] = MoneyMath::add($treatment[$id], (string) $row->total_cost, MoneyMath::MONEY_SCALE);
        }

        $direct = $this->emptyBucket($unitIds);
        $expenseRows = Expense::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->where('is_shared', false)
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('expense_date', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('expense_date', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'amount']);

        foreach ($expenseRows as $row) {
            $id = (int) $row->livestock_unit_id;
            $direct[$id] = MoneyMath::add($direct[$id], (string) $row->amount, MoneyMath::MONEY_SCALE);
        }

        $revenue = $this->emptyBucket($unitIds);
        $outputQty = array_fill_keys($unitIds, '0.000');

        $allocations = SaleItemAllocation::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereHas('saleItem', function (Builder $query) use ($filters): void {
                if ($filters->productId !== null) {
                    $query->where('product_id', $filters->productId);
                }

                $query->whereHas('sale', function (Builder $saleQuery) use ($filters): void {
                    if ($filters->dateFrom !== null) {
                        $saleQuery->whereDate('sold_on', '>=', $filters->dateFrom);
                    }

                    if ($filters->dateTo !== null) {
                        $saleQuery->whereDate('sold_on', '<=', $filters->dateTo);
                    }
                });
            })
            ->get(['livestock_unit_id', 'quantity', 'revenue']);

        foreach ($allocations as $allocation) {
            $id = (int) $allocation->livestock_unit_id;
            $revenue[$id] = MoneyMath::add($revenue[$id], (string) $allocation->revenue, MoneyMath::MONEY_SCALE);
            $outputQty[$id] = MoneyMath::add($outputQty[$id], (string) $allocation->quantity, MoneyMath::QUANTITY_SCALE);
        }

        $rows = [];

        foreach ($units as $unit) {
            $id = (int) $unit->getKey();
            $sharedCost = $shared['by_unit'][$id] ?? '0.00';
            $totalCost = '0.00';

            foreach ([$purchase[$id], $transport[$id], $feeding[$id], $treatment[$id], $direct[$id], $sharedCost] as $line) {
                $totalCost = MoneyMath::add($totalCost, $line, MoneyMath::MONEY_SCALE);
            }

            $status = $unit->status instanceof LivestockStatus
                ? $unit->status
                : LivestockStatus::from((string) $unit->status);
            $isFinal = in_array($status, [LivestockStatus::SoldOut, LivestockStatus::Closed], true);
            $quantity = $outputQty[$id];
            $costPerUnit = bccomp($quantity, '0', MoneyMath::QUANTITY_SCALE) > 0
                ? MoneyMath::round(MoneyMath::div($totalCost, $quantity, 8), 4)
                : null;
            $profit = $isFinal
                ? MoneyMath::sub($revenue[$id], $totalCost, MoneyMath::MONEY_SCALE)
                : null;

            $rows[] = [
                'id' => $id,
                'code' => $unit->code,
                'sector' => $this->sectors->value($unit),
                'sector_label' => $this->sectors->label($unit),
                'status' => $status->value,
                'status_label' => $status->label(),
                'started_on' => $unit->started_on?->toDateString(),
                'closed_on' => $unit->closed_on?->toDateString(),
                'is_final' => $isFinal,
                'revenue' => $revenue[$id],
                'purchase' => $purchase[$id],
                'transport' => $transport[$id],
                'feeding' => $feeding[$id],
                'treatment' => $treatment[$id],
                'direct' => $direct[$id],
                'shared' => $sharedCost,
                'total_cost' => $totalCost,
                'output_qty' => $quantity,
                'cost_per_unit' => $costPerUnit,
                'profit' => $profit,
                'is_loss' => $profit !== null && bccomp($profit, '0', MoneyMath::MONEY_SCALE) < 0,
                'invested_so_far' => $isFinal ? null : $totalCost,
                'revenue_so_far' => $isFinal ? null : $revenue[$id],
            ];
        }

        return [
            'rows' => $rows,
            'totals' => $this->summarize($rows),
            'shared' => $shared,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, string>
     */
    public function summarize(array $rows): array
    {
        $totals = [
            'revenue' => '0.00',
            'purchase' => '0.00',
            'transport' => '0.00',
            'feeding' => '0.00',
            'treatment' => '0.00',
            'direct' => '0.00',
            'shared' => '0.00',
            'total_cost' => '0.00',
            'output_qty' => '0.000',
            'final_revenue' => '0.00',
            'final_cost' => '0.00',
            'invested' => '0.00',
            'revenue_so_far' => '0.00',
            'profit' => '0.00',
        ];

        foreach ($rows as $row) {
            $totals['revenue'] = MoneyMath::add($totals['revenue'], (string) $row['revenue'], MoneyMath::MONEY_SCALE);
            $totals['purchase'] = MoneyMath::add($totals['purchase'], (string) $row['purchase'], MoneyMath::MONEY_SCALE);
            $totals['transport'] = MoneyMath::add($totals['transport'], (string) $row['transport'], MoneyMath::MONEY_SCALE);
            $totals['feeding'] = MoneyMath::add($totals['feeding'], (string) $row['feeding'], MoneyMath::MONEY_SCALE);
            $totals['treatment'] = MoneyMath::add($totals['treatment'], (string) $row['treatment'], MoneyMath::MONEY_SCALE);
            $totals['direct'] = MoneyMath::add($totals['direct'], (string) $row['direct'], MoneyMath::MONEY_SCALE);
            $totals['shared'] = MoneyMath::add($totals['shared'], (string) $row['shared'], MoneyMath::MONEY_SCALE);
            $totals['total_cost'] = MoneyMath::add($totals['total_cost'], (string) $row['total_cost'], MoneyMath::MONEY_SCALE);
            $totals['output_qty'] = MoneyMath::add($totals['output_qty'], (string) $row['output_qty'], MoneyMath::QUANTITY_SCALE);

            if ((bool) $row['is_final']) {
                $totals['final_revenue'] = MoneyMath::add($totals['final_revenue'], (string) $row['revenue'], MoneyMath::MONEY_SCALE);
                $totals['final_cost'] = MoneyMath::add($totals['final_cost'], (string) $row['total_cost'], MoneyMath::MONEY_SCALE);
            } else {
                $totals['invested'] = MoneyMath::add($totals['invested'], (string) $row['total_cost'], MoneyMath::MONEY_SCALE);
                $totals['revenue_so_far'] = MoneyMath::add($totals['revenue_so_far'], (string) $row['revenue'], MoneyMath::MONEY_SCALE);
            }
        }

        $totals['profit'] = MoneyMath::sub($totals['final_revenue'], $totals['final_cost'], MoneyMath::MONEY_SCALE);

        return $totals;
    }

    /**
     * @param  list<int>  $unitIds
     * @return array<int, string>
     */
    private function emptyBucket(array $unitIds): array
    {
        $bucket = [];

        foreach ($unitIds as $id) {
            $bucket[$id] = '0.00';
        }

        return $bucket;
    }
}
