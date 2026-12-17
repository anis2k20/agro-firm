<?php

namespace App\Services\Reports;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 sales report: completed and cancelled invoices with returns and
 * current due; totals exclude cancelled invoices.
 */
final class SalesReportService
{
    public function __construct(
        private readonly UnitSectorService $sectors,
        private readonly CustomerLedgerService $ledger,
    ) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   totals: array<string, string|int>
     * }
     */
    public function report(ReportFilters $filters): array
    {
        $allowedUnitIds = $this->sectors->allowedUnitIds($filters);
        $totals = [
            'completed_count' => 0,
            'cancelled_count' => 0,
            'subtotal' => '0.00',
            'discount_total' => '0.00',
            'total' => '0.00',
            'returns_total' => '0.00',
            'current_due' => '0.00',
        ];

        if ($allowedUnitIds === []) {
            return ['rows' => [], 'totals' => $totals];
        }

        $sales = Sale::query()
            ->with(['customer:id,name', 'returns:id,sale_id,total'])
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('sold_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('sold_on', '<=', $filters->dateTo))
            ->whereHas('items', function (Builder $items) use ($filters, $allowedUnitIds): void {
                if ($filters->productId !== null) {
                    $items->where('product_id', $filters->productId);
                }

                if ($allowedUnitIds !== null) {
                    $items->where(function (Builder $line) use ($allowedUnitIds): void {
                        $line->whereIn('livestock_unit_id', $allowedUnitIds)
                            ->orWhereHas('allocations', fn (Builder $allocations) => $allocations->whereIn('livestock_unit_id', $allowedUnitIds));
                    });
                }
            })
            ->orderByDesc('sold_on')
            ->orderByDesc('id')
            ->get();

        $rows = [];

        foreach ($sales as $sale) {
            $status = $sale->status instanceof SaleStatus
                ? $sale->status
                : SaleStatus::from((string) $sale->status);
            $completed = $status === SaleStatus::Completed;

            $returnsTotal = '0.00';

            foreach ($sale->returns as $return) {
                $returnsTotal = MoneyMath::add($returnsTotal, (string) $return->total, MoneyMath::MONEY_SCALE);
            }

            $currentDue = $completed ? $this->ledger->saleOutstanding($sale) : null;

            $row = [
                'id' => (int) $sale->getKey(),
                'invoice_no' => $sale->invoice_no,
                'sold_on' => $sale->sold_on?->toDateString(),
                'customer_name' => $sale->customer?->name,
                'status' => $status->value,
                'status_label' => $status->label(),
                'subtotal' => (string) $sale->subtotal,
                'discount_total' => (string) $sale->discount_total,
                'total' => (string) $sale->total,
                'returns_total' => $returnsTotal,
                'current_due' => $currentDue,
            ];

            if ($completed) {
                $totals['completed_count']++;
                $totals['subtotal'] = MoneyMath::add($totals['subtotal'], $row['subtotal'], MoneyMath::MONEY_SCALE);
                $totals['discount_total'] = MoneyMath::add($totals['discount_total'], $row['discount_total'], MoneyMath::MONEY_SCALE);
                $totals['total'] = MoneyMath::add($totals['total'], $row['total'], MoneyMath::MONEY_SCALE);
                $totals['returns_total'] = MoneyMath::add($totals['returns_total'], $row['returns_total'], MoneyMath::MONEY_SCALE);
                $totals['current_due'] = MoneyMath::add($totals['current_due'], (string) $currentDue, MoneyMath::MONEY_SCALE);
            } else {
                $totals['cancelled_count']++;
            }

            $rows[] = $row;
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
