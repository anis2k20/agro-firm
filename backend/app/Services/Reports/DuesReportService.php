<?php

namespace App\Services\Reports;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Sale;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 dues report: per-customer ledger due as of date_to, optional
 * activity in the period, open invoice count, and a credit limit column only
 * for roles with customers.credit_limit.
 */
final class DuesReportService
{
    public function __construct(private readonly CustomerLedgerService $ledger) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   totals: array<string, string|int>,
     *   has_activity: bool,
     *   include_credit_limit: bool
     * }
     */
    public function report(ReportFilters $filters, bool $includeCreditLimit): array
    {
        $dateFrom = $filters->dateFrom;
        $dateTo = $filters->dateTo;
        $hasActivity = $dateFrom !== null;

        $customers = Customer::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'phone', 'credit_limit']);

        $customerIds = $customers->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $entries = CustomerLedger::query()
            ->whereIn('customer_id', $customerIds)
            ->orderBy('id')
            ->get(['customer_id', 'entry_date', 'debit', 'credit']);

        $dueByCustomer = [];
        $periodDebit = [];
        $periodCredit = [];

        foreach ($customerIds as $id) {
            $dueByCustomer[$id] = '0.00';
            $periodDebit[$id] = '0.00';
            $periodCredit[$id] = '0.00';
        }

        foreach ($entries as $entry) {
            $id = (int) $entry->customer_id;
            $entryDate = (string) $entry->entry_date?->toDateString();

            if ($dateTo === null || $entryDate <= $dateTo) {
                $dueByCustomer[$id] = MoneyMath::sub(
                    MoneyMath::add($dueByCustomer[$id], (string) $entry->debit, MoneyMath::MONEY_SCALE),
                    (string) $entry->credit,
                    MoneyMath::MONEY_SCALE,
                );
            }

            if ($hasActivity && $entryDate >= $dateFrom && ($dateTo === null || $entryDate <= $dateTo)) {
                $periodDebit[$id] = MoneyMath::add($periodDebit[$id], (string) $entry->debit, MoneyMath::MONEY_SCALE);
                $periodCredit[$id] = MoneyMath::add($periodCredit[$id], (string) $entry->credit, MoneyMath::MONEY_SCALE);
            }
        }

        $dueCustomers = $customers
            ->filter(fn (Customer $customer): bool => bccomp($dueByCustomer[(int) $customer->getKey()], '0', MoneyMath::MONEY_SCALE) !== 0)
            ->values();

        $dueIds = $dueCustomers->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $openInvoices = [];

        foreach ($dueIds as $id) {
            $openInvoices[$id] = 0;
        }

        if ($dueIds !== []) {
            $sales = Sale::query()
                ->whereIn('customer_id', $dueIds)
                ->where('status', SaleStatus::Completed->value)
                ->get(['id', 'customer_id', 'total']);

            foreach ($sales as $sale) {
                if (bccomp($this->ledger->saleOutstanding($sale), '0', MoneyMath::MONEY_SCALE) > 0) {
                    $id = (int) $sale->customer_id;
                    $openInvoices[$id] = ($openInvoices[$id] ?? 0) + 1;
                }
            }
        }

        $rows = [];

        foreach ($dueCustomers as $customer) {
            $id = (int) $customer->getKey();

            $row = [
                'customer_id' => $id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'current_due' => $dueByCustomer[$id],
                'open_invoices' => $openInvoices[$id] ?? 0,
                'period_debit' => $periodDebit[$id],
                'period_credit' => $periodCredit[$id],
            ];

            if ($includeCreditLimit) {
                $row['credit_limit'] = (string) $customer->credit_limit;
            }

            $rows[] = $row;
        }

        $totals = [
            'total_due' => '0.00',
            'open_invoices' => 0,
            'period_debit' => '0.00',
            'period_credit' => '0.00',
        ];

        foreach ($rows as $row) {
            $totals['total_due'] = MoneyMath::add($totals['total_due'], (string) $row['current_due'], MoneyMath::MONEY_SCALE);
            $totals['open_invoices'] += (int) $row['open_invoices'];

            if ($hasActivity) {
                $totals['period_debit'] = MoneyMath::add($totals['period_debit'], (string) $row['period_debit'], MoneyMath::MONEY_SCALE);
                $totals['period_credit'] = MoneyMath::add($totals['period_credit'], (string) $row['period_credit'], MoneyMath::MONEY_SCALE);
            }
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'has_activity' => $hasActivity,
            'include_credit_limit' => $includeCreditLimit,
        ];
    }
}
