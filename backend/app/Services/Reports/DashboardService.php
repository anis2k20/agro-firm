<?php

namespace App\Services\Reports;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Enums\SaleStatus;
use App\Enums\UnitEventType;
use App\Models\CustomerLedger;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Production;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\UnitEvent;
use App\Models\VaccineSchedule;
use App\Services\Accounting\ItemStockService;
use App\Services\Accounting\MoneyMath;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 dashboard summary and Chart.js datasets. All money/stock
 * arithmetic uses bcmath via MoneyMath; money keys are never computed when
 * the viewer lacks reports.profit.
 */
final class DashboardService
{
    public function __construct(
        private readonly ItemStockService $stock,
        private readonly SectorReportService $sectors,
    ) {}

    /**
     * @return array{
     *   cards: array<string, mixed>,
     *   vaccine_reminders: list<array<string, mixed>>,
     *   charts: array<string, mixed>,
     *   include_money: bool
     * }
     */
    public function summary(bool $includeMoney): array
    {
        $today = CarbonImmutable::now()->startOfDay();
        $todayString = $today->toDateString();
        $cards = [];

        if ($includeMoney) {
            $cards['today_sales'] = $this->todaySales($todayString);
            $cards['today_collections'] = $this->todayCollections($todayString);
            $cards['total_due'] = $this->totalDue();
            $cards['today_expenses'] = $this->todayExpenses($todayString);
        }

        $cards['production_today'] = $this->todayProduction($todayString);
        $cards['deaths_7_days'] = $this->deathsInLastSevenDays($today);
        $cards['low_stock'] = $this->lowStock();

        $vaccines = $this->vaccineReminders($today);
        $cards['vaccines'] = [
            'overdue' => $vaccines['overdue_count'],
            'upcoming' => $vaccines['upcoming_count'],
        ];

        $charts = [];

        if ($includeMoney) {
            $charts['monthly_income_expense'] = $this->monthlyIncomeExpense($today);
            $charts['profit_by_sector'] = $this->profitBySector();
            $charts['expense_categories'] = $this->expenseCategories();
        }

        $charts['production_trend'] = $this->productionTrend($today);

        return [
            'cards' => $cards,
            'vaccine_reminders' => $vaccines['items'],
            'charts' => $charts,
            'include_money' => $includeMoney,
        ];
    }

    private function todaySales(string $today): string
    {
        $total = '0.00';
        $sales = Sale::query()
            ->where('status', SaleStatus::Completed->value)
            ->whereDate('sold_on', $today)
            ->pluck('total');

        foreach ($sales as $amount) {
            $total = MoneyMath::add($total, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        return $total;
    }

    private function todayCollections(string $today): string
    {
        $total = '0.00';
        $payments = Payment::query()
            ->whereNull('reversed_at')
            ->where('method', '!=', PaymentMethod::Voucher->value)
            ->whereDate('paid_on', $today)
            ->pluck('amount');

        foreach ($payments as $amount) {
            $total = MoneyMath::add($total, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        return $total;
    }

    private function totalDue(): string
    {
        $due = '0.00';
        $entries = CustomerLedger::query()->get(['debit', 'credit']);

        foreach ($entries as $entry) {
            $due = MoneyMath::add($due, (string) $entry->debit, MoneyMath::MONEY_SCALE);
            $due = MoneyMath::sub($due, (string) $entry->credit, MoneyMath::MONEY_SCALE);
        }

        return $due;
    }

    private function todayExpenses(string $today): string
    {
        $total = '0.00';
        $expenses = Expense::query()
            ->whereNull('voided_at')
            ->whereDate('expense_date', $today)
            ->pluck('amount');

        foreach ($expenses as $amount) {
            $total = MoneyMath::add($total, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        return $total;
    }

    /**
     * @return array{egg: string, milk: string}
     */
    private function todayProduction(string $today): array
    {
        $totals = [
            ProductKind::Egg->value => '0.000',
            ProductKind::Milk->value => '0.000',
        ];

        $productions = Production::query()
            ->with(['product:id,kind'])
            ->whereNull('voided_at')
            ->whereDate('produced_on', $today)
            ->whereHas('product', function (Builder $query): void {
                $query->whereIn('kind', [
                    ProductKind::Egg->value,
                    ProductKind::Milk->value,
                ]);
            })
            ->get(['product_id', 'quantity']);

        foreach ($productions as $production) {
            $product = $production->product;

            if ($product === null) {
                continue;
            }

            $kind = $product->kind instanceof ProductKind
                ? $product->kind
                : ProductKind::from((string) $product->kind);

            if (! array_key_exists($kind->value, $totals)) {
                continue;
            }

            $totals[$kind->value] = MoneyMath::add(
                $totals[$kind->value],
                (string) $production->quantity,
                MoneyMath::QUANTITY_SCALE,
            );
        }

        return [
            'egg' => $totals[ProductKind::Egg->value],
            'milk' => $totals[ProductKind::Milk->value],
        ];
    }

    private function deathsInLastSevenDays(CarbonImmutable $today): string
    {
        $total = '0.000';
        $from = $today->subDays(6)->toDateString();

        $events = UnitEvent::query()
            ->whereNull('voided_at')
            ->where('type', UnitEventType::Death->value)
            ->whereDate('occurred_on', '>=', $from)
            ->whereDate('occurred_on', '<=', $today->toDateString())
            ->pluck('quantity');

        foreach ($events as $quantity) {
            if ($quantity === null) {
                continue;
            }

            $total = MoneyMath::add($total, (string) $quantity, MoneyMath::QUANTITY_SCALE);
        }

        return $total;
    }

    /**
     * @return array{count: int, items: list<array<string, mixed>>}
     */
    private function lowStock(): array
    {
        $items = Item::query()
            ->where('is_active', true)
            ->orderBy('name_en')
            ->orderBy('id')
            ->get();

        $snapshots = $this->stock->snapshots($items);
        $locale = app()->getLocale();
        $lowItems = [];

        foreach ($items as $item) {
            $id = (int) $item->getKey();
            $snapshot = $snapshots[$id] ?? [
                'quantity' => '0.000',
                'average_cost' => '0.0000',
                'is_low' => true,
            ];

            if (! $snapshot['is_low']) {
                continue;
            }

            $lowItems[] = [
                'id' => $id,
                'name' => $locale === 'bn' ? $item->name_bn : $item->name_en,
                'quantity' => $snapshot['quantity'],
                'reorder_level' => (string) $item->reorder_level,
                'unit_label' => $item->unit?->label() ?? (string) $item->unit,
            ];
        }

        return [
            'count' => count($lowItems),
            'items' => $lowItems,
        ];
    }

    /**
     * @return array{
     *   overdue_count: int,
     *   upcoming_count: int,
     *   items: list<array<string, mixed>>
     * }
     */
    private function vaccineReminders(CarbonImmutable $today): array
    {
        $days = min(365, max(0, (int) Setting::value('vaccine_reminder_days', '3')));
        $todayString = $today->toDateString();
        $cutoff = $today->addDays($days)->toDateString();

        $schedules = VaccineSchedule::query()
            ->pending()
            ->with(['livestockUnit:id,code'])
            ->whereDate('due_on', '<=', $cutoff)
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $items = [];
        $overdueCount = 0;
        $upcomingCount = 0;

        foreach ($schedules as $schedule) {
            $dueOn = $schedule->due_on?->toDateString();
            $isOverdue = $dueOn !== null && $dueOn < $todayString;

            if ($isOverdue) {
                $overdueCount++;
            } else {
                $upcomingCount++;
            }

            $items[] = [
                'id' => (int) $schedule->getKey(),
                'title' => (string) $schedule->title,
                'unit_code' => $schedule->livestockUnit?->code ?? '—',
                'due_on' => $dueOn,
                'status' => $isOverdue ? 'overdue' : 'upcoming',
            ];
        }

        return [
            'overdue_count' => $overdueCount,
            'upcoming_count' => $upcomingCount,
            'items' => $items,
        ];
    }

    /**
     * @return array{labels: list<string>, income: list<string>, expense: list<string>}
     */
    private function monthlyIncomeExpense(CarbonImmutable $today): array
    {
        $start = $today->startOfMonth()->subMonths(11);
        $todayString = $today->toDateString();
        $keys = [];
        $labels = [];
        $income = [];
        $expense = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');
            $keys[] = $key;
            $labels[] = $month->translatedFormat('M Y');
            $income[$key] = '0.00';
            $expense[$key] = '0.00';
        }

        $sales = Sale::query()
            ->where('status', SaleStatus::Completed->value)
            ->whereDate('sold_on', '>=', $start->toDateString())
            ->whereDate('sold_on', '<=', $todayString)
            ->get(['sold_on', 'total']);

        foreach ($sales as $sale) {
            $key = $sale->sold_on?->format('Y-m');

            if ($key !== null && array_key_exists($key, $income)) {
                $income[$key] = MoneyMath::add($income[$key], (string) $sale->total, MoneyMath::MONEY_SCALE);
            }
        }

        $expenses = Expense::query()
            ->whereNull('voided_at')
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $todayString)
            ->get(['expense_date', 'amount']);

        foreach ($expenses as $item) {
            $key = $item->expense_date?->format('Y-m');

            if ($key !== null && array_key_exists($key, $expense)) {
                $expense[$key] = MoneyMath::add($expense[$key], (string) $item->amount, MoneyMath::MONEY_SCALE);
            }
        }

        return [
            'labels' => $labels,
            'income' => array_values($income),
            'expense' => array_values($expense),
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<string>}
     */
    private function profitBySector(): array
    {
        $report = $this->sectors->report(new ReportFilters());
        $labels = [];
        $values = [];

        foreach ($report['groups'] as $group) {
            $labels[] = (string) $group['label'];
            $values[] = (string) $group['totals']['profit'];
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<string>}
     */
    private function expenseCategories(): array
    {
        $expenses = Expense::query()
            ->whereNull('voided_at')
            ->get(['category', 'amount']);

        $totals = [];

        foreach (ExpenseCategory::cases() as $category) {
            $totals[$category->value] = '0.00';
        }

        foreach ($expenses as $expense) {
            $category = $expense->category instanceof ExpenseCategory
                ? $expense->category
                : ExpenseCategory::from((string) $expense->category);

            if (! array_key_exists($category->value, $totals)) {
                continue;
            }

            $totals[$category->value] = MoneyMath::add(
                $totals[$category->value],
                (string) $expense->amount,
                MoneyMath::MONEY_SCALE,
            );
        }

        $labels = [];
        $values = [];

        foreach (ExpenseCategory::cases() as $category) {
            $amount = $totals[$category->value];

            if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) === 0) {
                continue;
            }

            $labels[] = $category->label();
            $values[] = $amount;
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * @return array{
     *   labels: list<string>,
     *   datasets: list<array{kind: string, label: string, data: list<string>}>
     * }
     */
    private function productionTrend(CarbonImmutable $today): array
    {
        $start = $today->startOfMonth()->subMonths(11);
        $keys = [];
        $labels = [];
        $kinds = [ProductKind::Egg, ProductKind::Milk, ProductKind::Fish];
        $series = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');
            $keys[] = $key;
            $labels[] = $month->translatedFormat('M Y');
        }

        foreach ($kinds as $kind) {
            $series[$kind->value] = array_fill_keys($keys, '0.000');
        }

        $productions = Production::query()
            ->with(['product:id,kind'])
            ->whereNull('voided_at')
            ->whereDate('produced_on', '>=', $start->toDateString())
            ->whereDate('produced_on', '<=', $today->toDateString())
            ->get(['product_id', 'produced_on', 'quantity']);

        foreach ($productions as $production) {
            $product = $production->product;

            if ($product === null) {
                continue;
            }

            $kind = $product->kind instanceof ProductKind
                ? $product->kind
                : ProductKind::from((string) $product->kind);
            $key = $production->produced_on?->format('Y-m');

            if (! array_key_exists($kind->value, $series) || $key === null || ! array_key_exists($key, $series[$kind->value])) {
                continue;
            }

            $series[$kind->value][$key] = MoneyMath::add(
                $series[$kind->value][$key],
                (string) $production->quantity,
                MoneyMath::QUANTITY_SCALE,
            );
        }

        $datasets = [];

        foreach ($kinds as $kind) {
            $datasets[] = [
                'kind' => $kind->value,
                'label' => $kind->label(),
                'data' => array_values($series[$kind->value]),
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }
}
