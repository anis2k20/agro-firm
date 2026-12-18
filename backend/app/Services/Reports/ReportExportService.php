<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

/**
 * Builds Excel workbooks for every report page using the same report
 * services and filters as the on-screen views. Cost columns and credit limits
 * are only written when the viewer has the matching permission.
 */
final class ReportExportService
{
    public function __construct(
        private readonly UnitReportService $units,
        private readonly SectorReportService $sectors,
        private readonly FarmReportService $farm,
        private readonly FeedMedicineUsageReportService $usage,
        private readonly FcrReportService $fcr,
        private readonly MortalityReportService $mortality,
        private readonly DuesReportService $dues,
        private readonly SalesReportService $sales,
        private readonly StockReportService $stock,
        private readonly XlsxWriter $writer,
    ) {}

    public function permissionFor(string $type): ?string
    {
        return match ($type) {
            'units', 'sectors', 'farm', 'fcr', 'dues', 'sales' => 'reports.profit',
            'usage', 'mortality', 'stock' => 'reports.operational',
            default => null,
        };
    }

    /**
     * @return array{filename: string, contents: string}
     */
    public function export(
        string $type,
        ReportFilters $filters,
        bool $includeCosts,
        bool $includeCreditLimit,
    ): array {
        $sheets = match ($type) {
            'units' => $this->unitsSheets($filters),
            'sectors' => $this->sectorsSheets($filters),
            'farm' => $this->farmSheets($filters),
            'usage' => $this->usageSheets($filters, $includeCosts),
            'fcr' => $this->fcrSheets($filters),
            'mortality' => $this->mortalitySheets($filters),
            'dues' => $this->duesSheets($filters, $includeCreditLimit),
            'sales' => $this->salesSheets($filters),
            'stock' => $this->stockSheets($filters, $includeCosts),
            default => throw new \InvalidArgumentException('Unknown report type.'),
        };

        return [
            'filename' => 'report-'.$type.'-'.CarbonImmutable::now()->toDateString().'.xlsx',
            'contents' => $this->writer->write($sheets),
        ];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function unitsSheets(ReportFilters $filters): array
    {
        $report = $this->units->report($filters);
        $rows = [[
            $this->label('units', 'code'),
            $this->label('units', 'sector'),
            $this->label('units', 'status'),
            $this->label('units', 'revenue'),
            $this->label('units', 'purchase'),
            $this->label('units', 'transport'),
            $this->label('units', 'feeding'),
            $this->label('units', 'treatment'),
            $this->label('units', 'direct'),
            $this->label('units', 'shared'),
            $this->label('units', 'total_cost'),
            $this->label('units', 'output_qty'),
            $this->label('units', 'cost_per_unit'),
            $this->label('units', 'profit'),
            $this->label('units', 'invested_so_far'),
            $this->label('units', 'revenue_so_far'),
        ]];

        foreach ($report['rows'] as $row) {
            $isFinal = (bool) $row['is_final'];
            $rows[] = [
                (string) $row['code'],
                (string) $row['sector_label'],
                (string) $row['status_label'],
                (string) $row['revenue'],
                (string) $row['purchase'],
                (string) $row['transport'],
                (string) $row['feeding'],
                (string) $row['treatment'],
                (string) $row['direct'],
                (string) $row['shared'],
                (string) $row['total_cost'],
                (string) $row['output_qty'],
                $row['cost_per_unit'] === null ? '—' : (string) $row['cost_per_unit'],
                $isFinal ? (string) $row['profit'] : '—',
                $isFinal ? '—' : (string) ($row['invested_so_far'] ?? '—'),
                $isFinal ? '—' : (string) ($row['revenue_so_far'] ?? '—'),
            ];
        }

        if ($report['rows'] !== []) {
            $totals = $report['totals'];
            $rows[] = [
                $this->totalLabel(),
                '',
                '',
                (string) $totals['revenue'],
                (string) $totals['purchase'],
                (string) $totals['transport'],
                (string) $totals['feeding'],
                (string) $totals['treatment'],
                (string) $totals['direct'],
                (string) $totals['shared'],
                (string) $totals['total_cost'],
                (string) $totals['output_qty'],
                '—',
                (string) $totals['profit'],
                (string) $totals['invested'],
                (string) $totals['revenue_so_far'],
            ];
        }

        $shared = $report['shared'];

        return [
            ['name' => __('admin.reports.units.title'), 'rows' => $rows],
            ['name' => __('admin.reports.units.sections.shared'), 'rows' => [
                [__('admin.reports.export_summary'), __('admin.reports.export_value')],
                [$this->allocationLabel('total_shared'), (string) $shared['total_shared']],
                [$this->allocationLabel('allocated'), (string) $shared['allocated']],
                [$this->allocationLabel('unallocated'), (string) $shared['unallocated']],
            ]],
        ];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function sectorsSheets(ReportFilters $filters): array
    {
        $report = $this->sectors->report($filters);
        $sheets = [];

        foreach ($report['groups'] as $group) {
            $rows = [[
                $this->label('units', 'code'),
                $this->label('units', 'status'),
                $this->label('units', 'revenue'),
                $this->label('units', 'purchase'),
                $this->label('units', 'transport'),
                $this->label('units', 'feeding'),
                $this->label('units', 'treatment'),
                $this->label('units', 'direct'),
                $this->label('units', 'shared'),
                $this->label('units', 'total_cost'),
                $this->label('units', 'profit'),
                $this->label('units', 'invested_so_far'),
                $this->label('units', 'revenue_so_far'),
            ]];

            foreach ($group['rows'] as $row) {
                $isFinal = (bool) $row['is_final'];
                $rows[] = [
                    (string) $row['code'],
                    (string) $row['status_label'],
                    (string) $row['revenue'],
                    (string) $row['purchase'],
                    (string) $row['transport'],
                    (string) $row['feeding'],
                    (string) $row['treatment'],
                    (string) $row['direct'],
                    (string) $row['shared'],
                    (string) $row['total_cost'],
                    $isFinal ? (string) $row['profit'] : '—',
                    $isFinal ? '—' : (string) ($row['invested_so_far'] ?? '—'),
                    $isFinal ? '—' : (string) ($row['revenue_so_far'] ?? '—'),
                ];
            }

            $totals = $group['totals'];
            $rows[] = [
                $this->totalLabel(),
                '',
                (string) $totals['revenue'],
                (string) $totals['purchase'],
                (string) $totals['transport'],
                (string) $totals['feeding'],
                (string) $totals['treatment'],
                (string) $totals['direct'],
                (string) $totals['shared'],
                (string) $totals['total_cost'],
                (string) $totals['profit'],
                (string) $totals['invested'],
                (string) $totals['revenue_so_far'],
            ];

            $sheets[] = [
                'name' => (string) $group['label'],
                'rows' => $rows,
            ];
        }

        if ($sheets === []) {
            $sheets[] = [
                'name' => __('admin.reports.sectors.title'),
                'rows' => [[
                    $this->label('units', 'code'),
                    $this->label('units', 'status'),
                    $this->label('units', 'revenue'),
                    $this->label('units', 'profit'),
                ]],
            ];
        }

        return $sheets;
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function farmSheets(ReportFilters $filters): array
    {
        $report = $this->farm->report($filters);
        $summary = $report['summary'];
        $cash = $report['cash'];

        $summaryRows = [
            [__('admin.reports.export_summary'), __('admin.reports.export_value')],
        ];

        foreach ([
            'revenue',
            'purchase',
            'transport',
            'feeding',
            'treatment',
            'direct',
            'shared_allocated' => 'shared',
            'shared_unallocated' => 'unallocated',
            'total_shared',
            'total_cost',
            'investment' => 'investment',
            'revenue_so_far',
            'profit_label' => 'profit',
        ] as $field => $summaryKey) {
            if (is_int($field)) {
                $field = $summaryKey;
            }

            $summaryRows[] = [
                $this->label('farm', $field),
                (string) $summary[$summaryKey],
            ];
        }

        $cashRows = [
            [__('admin.reports.export_summary'), __('admin.reports.export_value')],
        ];

        foreach (['collections', 'cash_refunds', 'purchases_paid', 'expenses', 'spending', 'net'] as $field) {
            $cashRows[] = [
                $this->label('farm', $field === 'net' ? 'net_cash_flow' : $field),
                (string) $cash[$field],
            ];
        }

        $sheets = [
            ['name' => __('admin.reports.export_summary'), 'rows' => $summaryRows],
            ['name' => __('admin.reports.farm.cash'), 'rows' => $cashRows],
        ];

        foreach ($report['groups'] as $group) {
            $rows = [[
                $this->label('units', 'code'),
                $this->label('units', 'status'),
                $this->label('farm', 'revenue'),
                $this->label('farm', 'total_cost'),
                $this->label('units', 'profit'),
                $this->label('units', 'invested_so_far'),
                $this->label('units', 'revenue_so_far'),
            ]];

            foreach ($group['rows'] as $row) {
                $isFinal = (bool) $row['is_final'];
                $rows[] = [
                    (string) $row['code'],
                    (string) $row['status_label'],
                    (string) $row['revenue'],
                    (string) $row['total_cost'],
                    $isFinal ? (string) $row['profit'] : '—',
                    $isFinal ? '—' : (string) ($row['invested_so_far'] ?? '—'),
                    $isFinal ? '—' : (string) ($row['revenue_so_far'] ?? '—'),
                ];
            }

            $totals = $group['totals'];
            $rows[] = [
                $this->totalLabel(),
                '',
                (string) $totals['revenue'],
                (string) $totals['total_cost'],
                (string) $totals['profit'],
                (string) $totals['invested'],
                (string) $totals['revenue_so_far'],
            ];

            $sheets[] = [
                'name' => (string) $group['label'],
                'rows' => $rows,
            ];
        }

        return $sheets;
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function usageSheets(ReportFilters $filters, bool $includeCosts): array
    {
        $report = $this->usage->report($filters, $includeCosts);
        $headers = [
            $this->label('usage', 'item'),
            $this->label('usage', 'type'),
            $this->label('usage', 'unit'),
            $this->label('usage', 'quantity'),
        ];

        if ($report['include_costs']) {
            $headers[] = $this->label('usage', 'total_cost');
        }

        $rows = [$headers];

        foreach ($report['rows'] as $row) {
            $line = [
                (string) $row['name'],
                (string) $row['type_label'],
                (string) $row['unit_label'],
                (string) $row['quantity'],
            ];

            if ($report['include_costs']) {
                $line[] = (string) $row['total_cost'];
            }

            $rows[] = $line;
        }

        if ($report['rows'] !== []) {
            $totalLine = [$this->totalLabel(), '', '', (string) $report['totals']['quantity']];

            if ($report['include_costs']) {
                $totalLine[] = (string) $report['totals']['total_cost'];
            }

            $rows[] = $totalLine;
        }

        return [['name' => __('admin.reports.usage.title'), 'rows' => $rows]];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function fcrSheets(ReportFilters $filters): array
    {
        $report = $this->fcr->report($filters);
        $rows = [[
            $this->label('fcr', 'unit'),
            $this->label('fcr', 'sector'),
            $this->label('fcr', 'status'),
            $this->label('fcr', 'feed_kg'),
            $this->label('fcr', 'initial_biomass'),
            $this->label('fcr', 'sold_weight'),
            $this->label('fcr', 'estimated_biomass'),
            $this->label('fcr', 'latest_avg_weight'),
            $this->label('fcr', 'alive_qty'),
            $this->label('fcr', 'gain'),
            $this->label('fcr', 'fcr'),
        ]];

        foreach ($report['rows'] as $row) {
            $rows[] = [
                (string) $row['code'],
                (string) $row['sector_label'],
                (string) $row['status_label'],
                (string) $row['feed_kg'],
                $row['initial_biomass'] === null ? '—' : (string) $row['initial_biomass'],
                (string) $row['sold_weight'],
                $row['estimated_biomass'] === null ? '—' : (string) $row['estimated_biomass'],
                $row['latest_avg_weight'] === null ? '—' : (string) $row['latest_avg_weight'],
                (string) $row['alive_qty'],
                $row['gain'] === null ? '—' : (string) $row['gain'],
                $row['fcr'] === null ? '—' : (string) $row['fcr'],
            ];
        }

        if ($report['rows'] !== []) {
            $totals = $report['totals'];
            $rows[] = [
                $this->totalLabel(),
                '',
                '',
                (string) $totals['feed_kg'],
                '—',
                '—',
                '—',
                '—',
                '—',
                (string) $totals['gain'],
                $totals['fcr'] === null ? '—' : (string) $totals['fcr'],
            ];
        }

        return [['name' => __('admin.reports.fcr.title'), 'rows' => $rows]];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function mortalitySheets(ReportFilters $filters): array
    {
        $report = $this->mortality->report($filters);
        $rows = [[
            $this->label('mortality', 'unit'),
            $this->label('mortality', 'sector'),
            $this->label('mortality', 'status'),
            $this->label('mortality', 'initial'),
            $this->label('mortality', 'purchased'),
            $this->label('mortality', 'born'),
            $this->label('mortality', 'deaths'),
            $this->label('mortality', 'denominator'),
            $this->label('mortality', 'rate'),
        ]];

        foreach ($report['rows'] as $row) {
            $rows[] = [
                (string) $row['code'],
                (string) $row['sector_label'],
                (string) $row['status_label'],
                (string) $row['initial'],
                (string) $row['purchased'],
                (string) $row['born'],
                (string) $row['deaths'],
                (string) $row['denominator'],
                $row['rate'] === null ? '—' : (string) $row['rate'],
            ];
        }

        if ($report['rows'] !== []) {
            $totals = $report['totals'];
            $rows[] = [
                $this->totalLabel(),
                '',
                '',
                (string) $totals['initial'],
                (string) $totals['purchased'],
                (string) $totals['born'],
                (string) $totals['deaths'],
                (string) $totals['denominator'],
                $totals['rate'] === null ? '—' : (string) $totals['rate'],
            ];
        }

        return [['name' => __('admin.reports.mortality.title'), 'rows' => $rows]];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function duesSheets(ReportFilters $filters, bool $includeCreditLimit): array
    {
        $report = $this->dues->report($filters, $includeCreditLimit);
        $headers = [
            $this->label('dues', 'customer'),
            $this->label('dues', 'phone'),
            $this->label('dues', 'current_due'),
            $this->label('dues', 'open_invoices'),
        ];

        if ($report['include_credit_limit']) {
            $headers[] = $this->label('dues', 'credit_limit');
        }

        if ($report['has_activity']) {
            $headers[] = $this->label('dues', 'period_debit');
            $headers[] = $this->label('dues', 'period_credit');
        }

        $rows = [$headers];

        foreach ($report['rows'] as $row) {
            $line = [
                (string) $row['name'],
                (string) ($row['phone'] ?? ''),
                (string) $row['current_due'],
                (int) $row['open_invoices'],
            ];

            if ($report['include_credit_limit']) {
                $line[] = (string) ($row['credit_limit'] ?? '—');
            }

            if ($report['has_activity']) {
                $line[] = (string) $row['period_debit'];
                $line[] = (string) $row['period_credit'];
            }

            $rows[] = $line;
        }

        if ($report['rows'] !== []) {
            $totals = $report['totals'];
            $totalLine = [
                $this->totalLabel(),
                '',
                (string) $totals['total_due'],
                (int) $totals['open_invoices'],
            ];

            if ($report['include_credit_limit']) {
                $totalLine[] = '—';
            }

            if ($report['has_activity']) {
                $totalLine[] = (string) $totals['period_debit'];
                $totalLine[] = (string) $totals['period_credit'];
            }

            $rows[] = $totalLine;
        }

        return [['name' => __('admin.reports.dues.title'), 'rows' => $rows]];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function salesSheets(ReportFilters $filters): array
    {
        $report = $this->sales->report($filters);
        $summary = [
            [__('admin.reports.export_summary'), __('admin.reports.export_value')],
            [__('admin.reports.sales.completed_count'), $report['totals']['completed_count']],
            [__('admin.reports.sales.cancelled_count'), $report['totals']['cancelled_count']],
            [$this->label('sales', 'total'), (string) $report['totals']['total']],
            [$this->label('sales', 'returns_total'), (string) $report['totals']['returns_total']],
            [$this->label('sales', 'current_due'), (string) $report['totals']['current_due']],
        ];

        $rows = [[
            $this->label('sales', 'invoice_no'),
            $this->label('sales', 'sold_on'),
            $this->label('sales', 'customer'),
            $this->label('sales', 'status'),
            $this->label('sales', 'subtotal'),
            $this->label('sales', 'discount_total'),
            $this->label('sales', 'total'),
            $this->label('sales', 'returns_total'),
            $this->label('sales', 'current_due'),
        ]];

        foreach ($report['rows'] as $row) {
            $soldOn = $row['sold_on'] === null
                ? '—'
                : CarbonImmutable::parse((string) $row['sold_on'])->format('d/m/Y');
            $rows[] = [
                (string) $row['invoice_no'],
                $soldOn,
                (string) ($row['customer_name'] ?? __('admin.sales.walk_in')),
                (string) $row['status_label'],
                (string) $row['subtotal'],
                (string) $row['discount_total'],
                (string) $row['total'],
                (string) $row['returns_total'],
                $row['current_due'] === null ? '—' : (string) $row['current_due'],
            ];
        }

        if ($report['rows'] !== []) {
            $totals = $report['totals'];
            $rows[] = [
                __('admin.reports.sales.totals'),
                '',
                '',
                '',
                (string) $totals['subtotal'],
                (string) $totals['discount_total'],
                (string) $totals['total'],
                (string) $totals['returns_total'],
                (string) $totals['current_due'],
            ];
        }

        return [
            ['name' => __('admin.reports.export_summary'), 'rows' => $summary],
            ['name' => __('admin.reports.sales.title'), 'rows' => $rows],
        ];
    }

    /**
     * @return list<array{name: string, rows: list<list<string|int|null>>}>
     */
    private function stockSheets(ReportFilters $filters, bool $includeCosts): array
    {
        $report = $this->stock->report($filters, $includeCosts);

        $itemHeaders = [
            $this->label('stock', 'item'),
            $this->label('stock', 'type'),
            $this->label('stock', 'unit'),
            $this->label('stock', 'quantity'),
        ];

        if ($report['include_costs']) {
            $itemHeaders[] = $this->label('stock', 'average_cost');
        }

        $itemHeaders[] = $this->label('stock', 'status');
        $itemRows = [$itemHeaders];

        foreach ($report['items'] as $item) {
            $line = [
                (string) $item['name'],
                (string) $item['type_label'],
                (string) $item['unit_label'],
                (string) $item['quantity'],
            ];

            if ($report['include_costs']) {
                $line[] = (string) $item['average_cost'];
            }

            $line[] = $item['is_low'] ? __('admin.reports.stock.low') : __('admin.reports.stock.ok');
            $itemRows[] = $line;
        }

        $lotRows = [[
            $this->label('stock', 'product'),
            $this->label('stock', 'kind'),
            $this->label('stock', 'unit'),
            $this->label('stock', 'lot_remaining'),
        ]];

        foreach ($report['product_lots'] as $lot) {
            $lotRows[] = [
                (string) $lot['name'],
                (string) $lot['kind_label'],
                (string) $lot['unit_label'],
                (string) $lot['quantity_remaining'],
            ];
        }

        return [
            ['name' => __('admin.reports.export_summary'), 'rows' => [
                [__('admin.reports.export_summary'), __('admin.reports.export_value')],
                [__('admin.reports.stock.low_stock_count'), (int) $report['low_stock_count']],
            ]],
            ['name' => __('admin.reports.stock.items_title'), 'rows' => $itemRows],
            ['name' => __('admin.reports.stock.lots_title'), 'rows' => $lotRows],
        ];
    }

    private function label(string $section, string $key): string
    {
        return __('admin.reports.'.$section.'.fields.'.$key);
    }

    private function totalLabel(): string
    {
        return __('admin.reports.common.total');
    }

    private function allocationLabel(string $key): string
    {
        return __('admin.reports.units.allocation.'.$key);
    }
}
