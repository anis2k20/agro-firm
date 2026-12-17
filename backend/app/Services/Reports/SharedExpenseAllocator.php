<?php

namespace App\Services\Reports;

use App\Enums\SpeciesCategory;
use App\Models\Expense;
use App\Models\LivestockUnit;
use App\Services\Accounting\MoneyMath;
use Carbon\CarbonImmutable;

/**
 * R6: shared expenses are allocated to sectors by the stored percent amounts,
 * then spread inside a sector over the units active in the expense month
 * proportional to active days. Nothing computed here is stored.
 */
final class SharedExpenseAllocator
{
    /**
     * @return array{by_unit: array<int, string>, unallocated: string, allocated: string, total_shared: string}
     */
    public function allocate(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $expenses = Expense::query()
            ->whereNull('voided_at')
            ->where('is_shared', true)
            ->when($dateFrom !== null, fn ($query) => $query->where('expense_date', '>=', $dateFrom))
            ->when($dateTo !== null, fn ($query) => $query->where('expense_date', '<=', $dateTo))
            ->with('allocations')
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $byUnit = [];
        $unallocated = '0.00';
        $allocated = '0.00';
        $totalShared = '0.00';

        foreach ($expenses as $expense) {
            $amount = MoneyMath::money((string) $expense->amount);
            $totalShared = MoneyMath::add($totalShared, $amount, MoneyMath::MONEY_SCALE);

            $allocatedSum = '0.00';

            foreach ($expense->allocations as $allocation) {
                $allocatedSum = MoneyMath::add(
                    $allocatedSum,
                    MoneyMath::money((string) $allocation->amount),
                    MoneyMath::MONEY_SCALE,
                );
            }

            $expenseRemainder = MoneyMath::sub($amount, $allocatedSum, MoneyMath::MONEY_SCALE);

            if (bccomp($expenseRemainder, '0', MoneyMath::MONEY_SCALE) > 0) {
                $unallocated = MoneyMath::add($unallocated, $expenseRemainder, MoneyMath::MONEY_SCALE);
            }

            if ($expense->allocations->isEmpty()) {
                continue;
            }

            $expenseDate = CarbonImmutable::parse($expense->expense_date)->startOfDay();
            $monthStart = $expenseDate->startOfMonth();
            $monthEnd = $expenseDate->endOfMonth();

            foreach ($expense->allocations as $allocation) {
                $sector = $allocation->sector instanceof SpeciesCategory
                    ? $allocation->sector
                    : SpeciesCategory::from((string) $allocation->sector);

                $sectorAmount = MoneyMath::money((string) $allocation->amount);

                if (bccomp($sectorAmount, '0', MoneyMath::MONEY_SCALE) <= 0) {
                    continue;
                }

                $units = LivestockUnit::query()
                    ->whereHas('species', fn ($query) => $query->where('category', $sector->value))
                    ->whereDate('started_on', '<=', $monthEnd->toDateString())
                    ->where(function ($query) use ($monthStart): void {
                        $query->whereNull('closed_on')
                            ->orWhereDate('closed_on', '>=', $monthStart->toDateString());
                    })
                    ->orderBy('id')
                    ->get(['id', 'started_on', 'closed_on']);

                $days = [];

                foreach ($units as $unit) {
                    $startedOn = CarbonImmutable::parse($unit->started_on)->startOfDay();
                    $closedOn = $unit->closed_on !== null
                        ? CarbonImmutable::parse($unit->closed_on)->startOfDay()
                        : null;

                    $activeStart = $startedOn->gt($monthStart) ? $startedOn : $monthStart;
                    $activeEnd = $closedOn !== null && $closedOn->lt($monthEnd) ? $closedOn : $monthEnd;

                    if ($activeStart->gt($activeEnd)) {
                        continue;
                    }

                    $days[(int) $unit->getKey()] = (int) $activeStart->diffInDays($activeEnd) + 1;
                }

                if ($days === []) {
                    $unallocated = MoneyMath::add($unallocated, $sectorAmount, MoneyMath::MONEY_SCALE);

                    continue;
                }

                $totalDays = array_sum($days);
                $remaining = $sectorAmount;
                $unitIds = array_keys($days);
                $lastIndex = count($unitIds) - 1;

                foreach ($unitIds as $index => $unitId) {
                    if ($index === $lastIndex) {
                        $share = $remaining;
                    } else {
                        $share = MoneyMath::money(MoneyMath::div(
                            MoneyMath::mul($sectorAmount, (string) $days[$unitId], 8),
                            (string) $totalDays,
                            8,
                        ));
                    }

                    $remaining = MoneyMath::sub($remaining, $share, MoneyMath::MONEY_SCALE);
                    $byUnit[$unitId] = MoneyMath::add(
                        $byUnit[$unitId] ?? '0.00',
                        $share,
                        MoneyMath::MONEY_SCALE,
                    );
                }

                $allocated = MoneyMath::add($allocated, $sectorAmount, MoneyMath::MONEY_SCALE);
            }
        }

        return [
            'by_unit' => $byUnit,
            'unallocated' => $unallocated,
            'allocated' => $allocated,
            'total_shared' => $totalShared,
        ];
    }
}
