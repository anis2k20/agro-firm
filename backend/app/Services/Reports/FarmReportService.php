<?php

namespace App\Services\Reports;

use App\Enums\PaymentMethod;
use App\Enums\RefundMethod;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\SaleReturn;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 farm report: all sectors, unallocated shared costs, totals and the
 * cash-basis view (collections vs spending).
 */
final class FarmReportService
{
    public function __construct(private readonly SectorReportService $sectors) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   groups: list<array<string, mixed>>,
     *   summary: array<string, mixed>,
     *   cash: array<string, string>,
     *   shared: array{by_unit: array<int, string>, unallocated: string, allocated: string, total_shared: string}
     * }
     */
    public function report(ReportFilters $filters): array
    {
        $sectorReport = $this->sectors->report($filters);
        $totals = $sectorReport['totals'];
        $shared = $sectorReport['shared'];
        $unallocated = $shared['unallocated'];

        $totalCost = MoneyMath::add($totals['total_cost'], $unallocated, MoneyMath::MONEY_SCALE);
        $profit = MoneyMath::sub($totals['profit'], $unallocated, MoneyMath::MONEY_SCALE);

        $summary = [
            'revenue' => $totals['revenue'],
            'purchase' => $totals['purchase'],
            'transport' => $totals['transport'],
            'feeding' => $totals['feeding'],
            'treatment' => $totals['treatment'],
            'direct' => $totals['direct'],
            'shared' => $totals['shared'],
            'unallocated' => $unallocated,
            'total_shared' => $shared['total_shared'],
            'total_cost' => $totalCost,
            'final_revenue' => $totals['final_revenue'],
            'final_cost' => $totals['final_cost'],
            'investment' => $totals['invested'],
            'revenue_so_far' => $totals['revenue_so_far'],
            'profit' => $profit,
            'is_loss' => bccomp($profit, '0', MoneyMath::MONEY_SCALE) < 0,
        ];

        return [
            'rows' => $sectorReport['rows'],
            'groups' => $sectorReport['groups'],
            'summary' => $summary,
            'cash' => $this->cashBasis($filters->dateFrom, $filters->dateTo),
            'shared' => $shared,
        ];
    }

    /**
     * Cash-basis view: non-voucher, non-reversed collections minus cash refunds
     * and cash spending (active purchase paid amounts + active expenses).
     *
     * @return array<string, string>
     */
    private function cashBasis(?string $dateFrom, ?string $dateTo): array
    {
        $collections = '0.00';
        $payments = Payment::query()
            ->whereNull('reversed_at')
            ->where('method', '!=', PaymentMethod::Voucher->value)
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('paid_on', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('paid_on', '<=', $dateTo))
            ->pluck('amount');

        foreach ($payments as $amount) {
            $collections = MoneyMath::add($collections, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        $cashRefunds = '0.00';
        $refunds = SaleReturn::query()
            ->where('refund_method', RefundMethod::Cash->value)
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('returned_on', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('returned_on', '<=', $dateTo))
            ->pluck('total');

        foreach ($refunds as $amount) {
            $cashRefunds = MoneyMath::add($cashRefunds, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        $purchasesPaid = '0.00';
        $purchases = Purchase::query()
            ->whereNull('voided_at')
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('purchased_on', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('purchased_on', '<=', $dateTo))
            ->pluck('paid_amount');

        foreach ($purchases as $amount) {
            $purchasesPaid = MoneyMath::add($purchasesPaid, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        $expenses = '0.00';
        $expenseRows = Expense::query()
            ->whereNull('voided_at')
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('expense_date', '<=', $dateTo))
            ->pluck('amount');

        foreach ($expenseRows as $amount) {
            $expenses = MoneyMath::add($expenses, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        $spending = MoneyMath::add($purchasesPaid, $expenses, MoneyMath::MONEY_SCALE);
        $net = MoneyMath::sub(
            MoneyMath::sub($collections, $cashRefunds, MoneyMath::MONEY_SCALE),
            $spending,
            MoneyMath::MONEY_SCALE,
        );

        return [
            'collections' => $collections,
            'cash_refunds' => $cashRefunds,
            'purchases_paid' => $purchasesPaid,
            'expenses' => $expenses,
            'spending' => $spending,
            'net' => $net,
        ];
    }
}
