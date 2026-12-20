<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemType;
use App\Enums\SpeciesCategory;
use App\Http\Controllers\Controller;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Services\Reports\DuesReportService;
use App\Services\Reports\FarmReportService;
use App\Services\Reports\FcrReportService;
use App\Services\Reports\FeedMedicineUsageReportService;
use App\Services\Reports\MortalityReportService;
use App\Services\Reports\ReportExportService;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\SalesReportService;
use App\Services\Reports\SectorReportService;
use App\Services\Reports\StockReportService;
use App\Services\Reports\UnitReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ReportController extends Controller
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
        private readonly ReportExportService $export,
    ) {}

    public function units(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $report = $this->units->report($filters);
        $canViewUnits = $request->user()->can('livestock_units.view');

        return Inertia::render('Reports/Units', [
            'title' => __('admin.reports.units.title'),
            'subtitle' => __('admin.reports.units.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit', 'product'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
                'products' => $this->productOptions(),
            ],
            'report' => [
                'shared' => [
                    'total_shared' => (string) $report['shared']['total_shared'],
                    'allocated' => (string) $report['shared']['allocated'],
                    'unallocated' => (string) $report['shared']['unallocated'],
                ],
                'rows' => array_map(
                    fn (array $row): array => $this->unitRow($row, $canViewUnits),
                    $report['rows'],
                ),
                'totals' => $this->unitTotals($report['totals']),
            ],
            'urls' => [
                'index' => route('reports.units'),
                'export' => $this->exportUrl('units', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'shared_title' => __('admin.reports.units.sections.shared'),
                'total_shared' => __('admin.reports.units.allocation.total_shared'),
                'allocated' => __('admin.reports.units.allocation.allocated'),
                'unallocated' => __('admin.reports.units.allocation.unallocated'),
                'total' => __('admin.reports.common.total'),
                'empty' => __('admin.reports.units.empty'),
                'loss' => __('admin.reports.farm.loss'),
                'fields' => $this->unitFieldLabels(),
            ],
        ]);
    }

    public function sectors(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $report = $this->sectors->report($filters);
        $canViewUnits = $request->user()->can('livestock_units.view');

        $groups = array_map(function (array $group) use ($canViewUnits): array {
            return [
                'value' => (string) $group['value'],
                'label' => (string) $group['label'],
                'total_label' => __('admin.reports.sectors.sector_total', ['sector' => $group['label']]),
                'rows' => array_map(
                    fn (array $row): array => $this->sectorRow($row, $canViewUnits),
                    $group['rows'],
                ),
                'totals' => $this->unitTotals($group['totals']),
            ];
        }, $report['groups']);

        return Inertia::render('Reports/Sectors', [
            'title' => __('admin.reports.sectors.title'),
            'subtitle' => __('admin.reports.sectors.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit', 'product'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
                'products' => $this->productOptions(),
            ],
            'report' => ['groups' => $groups],
            'urls' => [
                'index' => route('reports.sectors'),
                'export' => $this->exportUrl('sectors', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'total' => __('admin.reports.common.total'),
                'empty' => __('admin.reports.sectors.empty'),
                'fields' => $this->unitFieldLabels(),
            ],
        ]);
    }

    public function farm(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $report = $this->farm->report($filters);
        $canViewUnits = $request->user()->can('livestock_units.view');
        $summary = $report['summary'];
        $cash = $report['cash'];

        $groups = array_map(function (array $group) use ($canViewUnits): array {
            return [
                'value' => (string) $group['value'],
                'label' => (string) $group['label'],
                'rows' => array_map(
                    fn (array $row): array => $this->farmRow($row, $canViewUnits),
                    $group['rows'],
                ),
                'totals' => [
                    'revenue' => (string) $group['totals']['revenue'],
                    'total_cost' => (string) $group['totals']['total_cost'],
                    'profit' => (string) $group['totals']['profit'],
                    'invested' => (string) $group['totals']['invested'],
                    'revenue_so_far' => (string) $group['totals']['revenue_so_far'],
                ],
            ];
        }, $report['groups']);

        return Inertia::render('Reports/Farm', [
            'title' => __('admin.reports.farm.title'),
            'subtitle' => __('admin.reports.farm.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit', 'product'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
                'products' => $this->productOptions(),
            ],
            'report' => [
                'summary' => [
                    'revenue' => (string) $summary['revenue'],
                    'purchase' => (string) $summary['purchase'],
                    'transport' => (string) $summary['transport'],
                    'feeding' => (string) $summary['feeding'],
                    'treatment' => (string) $summary['treatment'],
                    'direct' => (string) $summary['direct'],
                    'shared' => (string) $summary['shared'],
                    'unallocated' => (string) $summary['unallocated'],
                    'total_shared' => (string) $summary['total_shared'],
                    'total_cost' => (string) $summary['total_cost'],
                    'investment' => (string) $summary['investment'],
                    'revenue_so_far' => (string) $summary['revenue_so_far'],
                    'profit' => (string) $summary['profit'],
                    'is_loss' => (bool) $summary['is_loss'],
                ],
                'cash' => [
                    'collections' => (string) $cash['collections'],
                    'cash_refunds' => (string) $cash['cash_refunds'],
                    'purchases_paid' => (string) $cash['purchases_paid'],
                    'expenses' => (string) $cash['expenses'],
                    'spending' => (string) $cash['spending'],
                    'net' => (string) $cash['net'],
                ],
                'groups' => $groups,
            ],
            'urls' => [
                'index' => route('reports.farm'),
                'export' => $this->exportUrl('farm', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'summary_title' => __('admin.reports.farm.summary'),
                'cash_title' => __('admin.reports.farm.cash'),
                'total' => __('admin.reports.common.total'),
                'empty' => __('admin.reports.farm.empty'),
                'loss' => __('admin.reports.farm.loss'),
                'summary_fields' => [
                    'revenue' => __('admin.reports.farm.fields.revenue'),
                    'purchase' => __('admin.reports.farm.fields.purchase'),
                    'transport' => __('admin.reports.farm.fields.transport'),
                    'feeding' => __('admin.reports.farm.fields.feeding'),
                    'treatment' => __('admin.reports.farm.fields.treatment'),
                    'direct' => __('admin.reports.farm.fields.direct'),
                    'shared_allocated' => __('admin.reports.farm.fields.shared_allocated'),
                    'shared_unallocated' => __('admin.reports.farm.fields.shared_unallocated'),
                    'total_shared' => __('admin.reports.farm.fields.total_shared'),
                    'total_cost' => __('admin.reports.farm.fields.total_cost'),
                    'investment' => __('admin.reports.farm.fields.investment'),
                    'revenue_so_far' => __('admin.reports.farm.fields.revenue_so_far'),
                    'profit_label' => __('admin.reports.farm.fields.profit_label'),
                ],
                'cash_fields' => [
                    'collections' => __('admin.reports.farm.fields.collections'),
                    'cash_refunds' => __('admin.reports.farm.fields.cash_refunds'),
                    'purchases_paid' => __('admin.reports.farm.fields.purchases_paid'),
                    'expenses' => __('admin.reports.farm.fields.expenses'),
                    'spending' => __('admin.reports.farm.fields.spending'),
                    'net_cash_flow' => __('admin.reports.farm.fields.net_cash_flow'),
                ],
                'fields' => [
                    'code' => __('admin.reports.units.fields.code'),
                    'status' => __('admin.reports.units.fields.status'),
                    'revenue' => __('admin.reports.farm.fields.revenue'),
                    'total_cost' => __('admin.reports.farm.fields.total_cost'),
                    'profit' => __('admin.reports.units.fields.profit'),
                    'invested_so_far' => __('admin.reports.units.fields.invested_so_far'),
                    'revenue_so_far' => __('admin.reports.units.fields.revenue_so_far'),
                ],
            ],
        ]);
    }

    public function usage(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.operational');
        $filters = ReportFilters::fromRequest($request);
        $canSeeCosts = $request->user()->can('reports.profit');
        $report = $this->usage->report($filters, $canSeeCosts);

        $rows = array_map(static function (array $row): array {
            $mapped = [
                'item_id' => (int) $row['item_id'],
                'name' => (string) $row['name'],
                'type' => (string) $row['type'],
                'type_label' => (string) $row['type_label'],
                'unit_label' => (string) $row['unit_label'],
                'quantity' => (string) $row['quantity'],
            ];

            if (array_key_exists('total_cost', $row)) {
                $mapped['total_cost'] = (string) $row['total_cost'];
            }

            return $mapped;
        }, $report['rows']);

        $totals = ['quantity' => (string) $report['totals']['quantity']];

        if (array_key_exists('total_cost', $report['totals'])) {
            $totals['total_cost'] = (string) $report['totals']['total_cost'];
        }

        $labels = [
            'filters' => $this->filterLabels(),
            'total' => __('admin.reports.common.total'),
            'empty' => __('admin.reports.usage.empty'),
            'fields' => [
                'item' => __('admin.reports.usage.fields.item'),
                'type' => __('admin.reports.usage.fields.type'),
                'unit' => __('admin.reports.usage.fields.unit'),
                'quantity' => __('admin.reports.usage.fields.quantity'),
            ],
        ];

        if ($canSeeCosts) {
            $labels['fields']['total_cost'] = __('admin.reports.usage.fields.total_cost');
        }

        return Inertia::render('Reports/Usage', [
            'title' => __('admin.reports.usage.title'),
            'subtitle' => __('admin.reports.usage.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit', 'item_type'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
                'item_types' => ItemType::options(),
            ],
            'report' => [
                'include_costs' => $report['include_costs'],
                'rows' => $rows,
                'totals' => $totals,
            ],
            'urls' => [
                'index' => route('reports.usage'),
                'export' => $this->exportUrl('usage', $filters),
            ],
            'labels' => $labels,
        ]);
    }

    public function fcr(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $report = $this->fcr->report($filters);

        $rows = array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'sector_label' => (string) $row['sector_label'],
            'status_label' => (string) $row['status_label'],
            'feed_kg' => (string) $row['feed_kg'],
            'initial_biomass' => $row['initial_biomass'] === null ? null : (string) $row['initial_biomass'],
            'sold_weight' => (string) $row['sold_weight'],
            'estimated_biomass' => $row['estimated_biomass'] === null ? null : (string) $row['estimated_biomass'],
            'latest_avg_weight' => $row['latest_avg_weight'] === null ? null : (string) $row['latest_avg_weight'],
            'alive_qty' => (string) $row['alive_qty'],
            'gain' => $row['gain'] === null ? null : (string) $row['gain'],
            'fcr' => $row['fcr'] === null ? null : (string) $row['fcr'],
        ], $report['rows']);

        return Inertia::render('Reports/Fcr', [
            'title' => __('admin.reports.fcr.title'),
            'subtitle' => __('admin.reports.fcr.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
            ],
            'report' => [
                'rows' => $rows,
                'totals' => [
                    'feed_kg' => (string) $report['totals']['feed_kg'],
                    'gain' => (string) $report['totals']['gain'],
                    'fcr' => $report['totals']['fcr'] === null ? null : (string) $report['totals']['fcr'],
                ],
            ],
            'urls' => [
                'index' => route('reports.fcr'),
                'export' => $this->exportUrl('fcr', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'total' => __('admin.reports.common.total'),
                'empty' => __('admin.reports.fcr.empty'),
                'fields' => [
                    'unit' => __('admin.reports.fcr.fields.unit'),
                    'sector' => __('admin.reports.fcr.fields.sector'),
                    'status' => __('admin.reports.fcr.fields.status'),
                    'feed_kg' => __('admin.reports.fcr.fields.feed_kg'),
                    'initial_biomass' => __('admin.reports.fcr.fields.initial_biomass'),
                    'sold_weight' => __('admin.reports.fcr.fields.sold_weight'),
                    'estimated_biomass' => __('admin.reports.fcr.fields.estimated_biomass'),
                    'latest_avg_weight' => __('admin.reports.fcr.fields.latest_avg_weight'),
                    'alive_qty' => __('admin.reports.fcr.fields.alive_qty'),
                    'gain' => __('admin.reports.fcr.fields.gain'),
                    'fcr' => __('admin.reports.fcr.fields.fcr'),
                ],
            ],
        ]);
    }

    public function mortality(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.operational');
        $filters = ReportFilters::fromRequest($request);
        $report = $this->mortality->report($filters);

        $rows = array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'sector_label' => (string) $row['sector_label'],
            'status_label' => (string) $row['status_label'],
            'initial' => (string) $row['initial'],
            'purchased' => (string) $row['purchased'],
            'born' => (string) $row['born'],
            'deaths' => (string) $row['deaths'],
            'denominator' => (string) $row['denominator'],
            'rate' => $this->ratePercent($row['rate']),
        ], $report['rows']);

        return Inertia::render('Reports/Mortality', [
            'title' => __('admin.reports.mortality.title'),
            'subtitle' => __('admin.reports.mortality.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
            ],
            'report' => [
                'rows' => $rows,
                'totals' => [
                    'initial' => (string) $report['totals']['initial'],
                    'purchased' => (string) $report['totals']['purchased'],
                    'born' => (string) $report['totals']['born'],
                    'deaths' => (string) $report['totals']['deaths'],
                    'denominator' => (string) $report['totals']['denominator'],
                    'rate' => $this->ratePercent($report['totals']['rate']),
                ],
            ],
            'urls' => [
                'index' => route('reports.mortality'),
                'export' => $this->exportUrl('mortality', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'total' => __('admin.reports.common.total'),
                'empty' => __('admin.reports.mortality.empty'),
                'fields' => [
                    'unit' => __('admin.reports.mortality.fields.unit'),
                    'sector' => __('admin.reports.mortality.fields.sector'),
                    'status' => __('admin.reports.mortality.fields.status'),
                    'initial' => __('admin.reports.mortality.fields.initial'),
                    'purchased' => __('admin.reports.mortality.fields.purchased'),
                    'born' => __('admin.reports.mortality.fields.born'),
                    'deaths' => __('admin.reports.mortality.fields.deaths'),
                    'denominator' => __('admin.reports.mortality.fields.denominator'),
                    'rate' => __('admin.reports.mortality.fields.rate'),
                ],
            ],
        ]);
    }

    public function dues(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $canSeeCreditLimit = $request->user()->can('customers.credit_limit');
        $canViewCustomers = $request->user()->can('customers.view');
        $report = $this->dues->report($filters, $canSeeCreditLimit);
        $includeCreditLimit = (bool) $report['include_credit_limit'];
        $hasActivity = (bool) $report['has_activity'];

        $rows = array_map(function (array $row) use ($canViewCustomers, $includeCreditLimit, $hasActivity): array {
            $mapped = [
                'customer_id' => (int) $row['customer_id'],
                'name' => (string) $row['name'],
                'phone' => $row['phone'] === null ? null : (string) $row['phone'],
                'current_due' => (string) $row['current_due'],
                'open_invoices' => (int) $row['open_invoices'],
            ];

            if ($includeCreditLimit) {
                $mapped['credit_limit'] = (string) $row['credit_limit'];
            }

            if ($hasActivity) {
                $mapped['period_debit'] = (string) $row['period_debit'];
                $mapped['period_credit'] = (string) $row['period_credit'];
            }

            if ($canViewCustomers) {
                $mapped['show_url'] = route('customers.show', $mapped['customer_id']);
            }

            return $mapped;
        }, $report['rows']);

        $totals = [
            'total_due' => (string) $report['totals']['total_due'],
            'open_invoices' => (int) $report['totals']['open_invoices'],
        ];

        if ($hasActivity) {
            $totals['period_debit'] = (string) $report['totals']['period_debit'];
            $totals['period_credit'] = (string) $report['totals']['period_credit'];
        }

        $fields = [
            'customer' => __('admin.reports.dues.fields.customer'),
            'phone' => __('admin.reports.dues.fields.phone'),
            'current_due' => __('admin.reports.dues.fields.current_due'),
            'open_invoices' => __('admin.reports.dues.fields.open_invoices'),
        ];

        if ($includeCreditLimit) {
            $fields['credit_limit'] = __('admin.reports.dues.fields.credit_limit');
        }

        if ($hasActivity) {
            $fields['period_debit'] = __('admin.reports.dues.fields.period_debit');
            $fields['period_credit'] = __('admin.reports.dues.fields.period_credit');
        }

        return Inertia::render('Reports/Dues', [
            'title' => __('admin.reports.dues.title'),
            'subtitle' => __('admin.reports.dues.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates'],
            'options' => [],
            'report' => [
                'include_credit_limit' => $includeCreditLimit,
                'has_activity' => $hasActivity,
                'rows' => $rows,
                'totals' => $totals,
            ],
            'urls' => [
                'index' => route('reports.dues'),
                'export' => $this->exportUrl('dues', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'total' => __('admin.reports.dues.totals'),
                'empty' => __('admin.reports.dues.empty'),
                'fields' => $fields,
            ],
        ]);
    }

    public function sales(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $canViewSales = $request->user()->can('sales.view');
        $report = $this->sales->report($filters);

        $rows = array_map(
            fn (array $row): array => $this->salesRow($row, $canViewSales),
            $report['rows'],
        );

        $totals = $report['totals'];

        return Inertia::render('Reports/Sales', [
            'title' => __('admin.reports.sales.title'),
            'subtitle' => __('admin.reports.sales.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['dates', 'sector', 'unit', 'product'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
                'products' => $this->productOptions(),
            ],
            'report' => [
                'rows' => $rows,
                'totals' => [
                    'completed_count' => (int) $totals['completed_count'],
                    'cancelled_count' => (int) $totals['cancelled_count'],
                    'subtotal' => (string) $totals['subtotal'],
                    'discount_total' => (string) $totals['discount_total'],
                    'total' => (string) $totals['total'],
                    'returns_total' => (string) $totals['returns_total'],
                    'current_due' => (string) $totals['current_due'],
                ],
            ],
            'urls' => [
                'index' => route('reports.sales'),
                'export' => $this->exportUrl('sales', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'total' => __('admin.reports.common.total'),
                'totals_label' => __('admin.reports.sales.totals'),
                'empty' => __('admin.reports.sales.empty'),
                'walk_in' => __('admin.sales.walk_in'),
                'summary' => [
                    'completed_count' => __('admin.reports.sales.completed_count'),
                    'cancelled_count' => __('admin.reports.sales.cancelled_count'),
                    'total' => __('admin.reports.sales.fields.total'),
                    'returns_total' => __('admin.reports.sales.fields.returns_total'),
                    'current_due' => __('admin.reports.sales.fields.current_due'),
                ],
                'fields' => [
                    'invoice_no' => __('admin.reports.sales.fields.invoice_no'),
                    'sold_on' => __('admin.reports.sales.fields.sold_on'),
                    'customer' => __('admin.reports.sales.fields.customer'),
                    'status' => __('admin.reports.sales.fields.status'),
                    'subtotal' => __('admin.reports.sales.fields.subtotal'),
                    'discount_total' => __('admin.reports.sales.fields.discount_total'),
                    'total' => __('admin.reports.sales.fields.total'),
                    'returns_total' => __('admin.reports.sales.fields.returns_total'),
                    'current_due' => __('admin.reports.sales.fields.current_due'),
                ],
            ],
        ]);
    }

    public function stock(Request $request): InertiaResponse
    {
        $this->ensureCan($request, 'reports.operational');
        $filters = ReportFilters::fromRequest($request);
        $canSeeCosts = $request->user()->can('reports.profit');
        $report = $this->stock->report($filters, $canSeeCosts);

        $items = array_map(static function (array $item): array {
            $mapped = [
                'id' => (int) $item['id'],
                'name' => (string) $item['name'],
                'type' => (string) $item['type'],
                'type_label' => (string) $item['type_label'],
                'unit_label' => (string) $item['unit_label'],
                'quantity' => (string) $item['quantity'],
                'is_low' => (bool) $item['is_low'],
            ];

            if (array_key_exists('average_cost', $item)) {
                $mapped['average_cost'] = (string) $item['average_cost'];
            }

            return $mapped;
        }, $report['items']);

        $lots = array_map(static fn (array $lot): array => [
            'product_id' => (int) $lot['product_id'],
            'name' => (string) $lot['name'],
            'kind_label' => (string) $lot['kind_label'],
            'unit_label' => (string) $lot['unit_label'],
            'quantity_remaining' => (string) $lot['quantity_remaining'],
        ], $report['product_lots']);

        $fields = [
            'item' => __('admin.reports.stock.fields.item'),
            'type' => __('admin.reports.stock.fields.type'),
            'unit' => __('admin.reports.stock.fields.unit'),
            'quantity' => __('admin.reports.stock.fields.quantity'),
            'status' => __('admin.reports.stock.fields.status'),
            'product' => __('admin.reports.stock.fields.product'),
            'kind' => __('admin.reports.stock.fields.kind'),
            'lot_remaining' => __('admin.reports.stock.fields.lot_remaining'),
        ];

        if ($canSeeCosts) {
            $fields['average_cost'] = __('admin.reports.stock.fields.average_cost');
        }

        return Inertia::render('Reports/Stock', [
            'title' => __('admin.reports.stock.title'),
            'subtitle' => __('admin.reports.stock.subtitle'),
            'filters' => $this->filterProps($filters),
            'fields' => ['sector', 'unit', 'product', 'item_type'],
            'options' => [
                'sectors' => $this->sectorOptions(),
                'units' => $this->unitOptions(),
                'products' => $this->productOptions(),
                'item_types' => ItemType::options(),
            ],
            'report' => [
                'include_costs' => $report['include_costs'],
                'low_stock_count' => (int) $report['low_stock_count'],
                'items' => $items,
                'product_lots' => $lots,
            ],
            'urls' => [
                'index' => route('reports.stock'),
                'export' => $this->exportUrl('stock', $filters),
            ],
            'labels' => [
                'filters' => $this->filterLabels(),
                'items_title' => __('admin.reports.stock.items_title'),
                'lots_title' => __('admin.reports.stock.lots_title'),
                'low_stock_count' => __('admin.reports.stock.low_stock_count'),
                'empty_items' => __('admin.reports.stock.empty_items'),
                'empty_lots' => __('admin.reports.stock.empty_lots'),
                'low' => __('admin.reports.stock.low'),
                'ok' => __('admin.reports.stock.ok'),
                'fields' => $fields,
            ],
        ]);
    }

    public function export(Request $request, string $type): Response
    {
        $permission = $this->export->permissionFor($type);

        if ($permission === null) {
            abort(404);
        }

        $this->ensureCan($request, $permission);

        $user = $request->user();
        $filters = ReportFilters::fromRequest($request);
        $result = $this->export->export(
            $type,
            $filters,
            $user->can('reports.profit'),
            $user->can('customers.credit_limit'),
        );

        return response()->make($result['contents'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ensureCan(Request $request, string $permission): void
    {
        abort_unless($request->user()?->can($permission) ?? false, 403);
    }

    /**
     * @return array{
     *   date_from: string|null,
     *   date_to: string|null,
     *   sector: string|null,
     *   unit_id: int|null,
     *   product_id: int|null,
     *   item_type: string|null
     * }
     */
    private function filterProps(ReportFilters $filters): array
    {
        return [
            'date_from' => $filters->dateFrom,
            'date_to' => $filters->dateTo,
            'sector' => $filters->sector?->value,
            'unit_id' => $filters->unitId,
            'product_id' => $filters->productId,
            'item_type' => $filters->itemType?->value,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function filterLabels(): array
    {
        return [
            'filter' => __('admin.common.filter'),
            'reset' => __('admin.common.reset'),
            'export' => __('admin.reports.export'),
            'none' => __('admin.common.none'),
            'date_from' => __('admin.reports.filters.date_from'),
            'date_to' => __('admin.reports.filters.date_to'),
            'sector' => __('admin.reports.filters.sector'),
            'unit' => __('admin.reports.filters.unit'),
            'product' => __('admin.reports.filters.product'),
            'item_type' => __('admin.reports.filters.item_type'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function unitFieldLabels(): array
    {
        return [
            'code' => __('admin.reports.units.fields.code'),
            'sector' => __('admin.reports.units.fields.sector'),
            'status' => __('admin.reports.units.fields.status'),
            'revenue' => __('admin.reports.units.fields.revenue'),
            'purchase' => __('admin.reports.units.fields.purchase'),
            'transport' => __('admin.reports.units.fields.transport'),
            'feeding' => __('admin.reports.units.fields.feeding'),
            'treatment' => __('admin.reports.units.fields.treatment'),
            'direct' => __('admin.reports.units.fields.direct'),
            'shared' => __('admin.reports.units.fields.shared'),
            'total_cost' => __('admin.reports.units.fields.total_cost'),
            'output_qty' => __('admin.reports.units.fields.output_qty'),
            'cost_per_unit' => __('admin.reports.units.fields.cost_per_unit'),
            'profit' => __('admin.reports.units.fields.profit'),
            'invested_so_far' => __('admin.reports.units.fields.invested_so_far'),
            'revenue_so_far' => __('admin.reports.units.fields.revenue_so_far'),
        ];
    }

    private function exportUrl(string $type, ReportFilters $filters): string
    {
        $query = array_filter([
            'type' => $type,
            'date_from' => $filters->dateFrom,
            'date_to' => $filters->dateTo,
            'sector' => $filters->sector?->value,
            'unit_id' => $filters->unitId,
            'product_id' => $filters->productId,
            'item_type' => $filters->itemType?->value,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('reports.export', $query);
    }

    private function ratePercent(mixed $rate): ?string
    {
        return $rate === null ? null : (string) $rate.'%';
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function unitRow(array $row, bool $canViewUnits): array
    {
        $mapped = [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'sector_label' => (string) $row['sector_label'],
            'status' => (string) $row['status'],
            'status_label' => (string) $row['status_label'],
            'revenue' => (string) $row['revenue'],
            'purchase' => (string) $row['purchase'],
            'transport' => (string) $row['transport'],
            'feeding' => (string) $row['feeding'],
            'treatment' => (string) $row['treatment'],
            'direct' => (string) $row['direct'],
            'shared' => (string) $row['shared'],
            'total_cost' => (string) $row['total_cost'],
            'output_qty' => (string) $row['output_qty'],
            'cost_per_unit' => $row['cost_per_unit'] === null ? null : (string) $row['cost_per_unit'],
            'profit' => $row['profit'] === null ? null : (string) $row['profit'],
            'is_final' => (bool) $row['is_final'],
            'is_loss' => (bool) $row['is_loss'],
            'invested_so_far' => $row['invested_so_far'] === null ? null : (string) $row['invested_so_far'],
            'revenue_so_far' => $row['revenue_so_far'] === null ? null : (string) $row['revenue_so_far'],
        ];

        if ($canViewUnits) {
            $mapped['show_url'] = route('livestock-units.show', (int) $row['id']);
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function sectorRow(array $row, bool $canViewUnits): array
    {
        $mapped = [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'status_label' => (string) $row['status_label'],
            'revenue' => (string) $row['revenue'],
            'purchase' => (string) $row['purchase'],
            'transport' => (string) $row['transport'],
            'feeding' => (string) $row['feeding'],
            'treatment' => (string) $row['treatment'],
            'direct' => (string) $row['direct'],
            'shared' => (string) $row['shared'],
            'total_cost' => (string) $row['total_cost'],
            'profit' => $row['profit'] === null ? null : (string) $row['profit'],
            'is_final' => (bool) $row['is_final'],
            'invested_so_far' => $row['invested_so_far'] === null ? null : (string) $row['invested_so_far'],
            'revenue_so_far' => $row['revenue_so_far'] === null ? null : (string) $row['revenue_so_far'],
        ];

        if ($canViewUnits) {
            $mapped['show_url'] = route('livestock-units.show', (int) $row['id']);
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function farmRow(array $row, bool $canViewUnits): array
    {
        $mapped = [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'status_label' => (string) $row['status_label'],
            'revenue' => (string) $row['revenue'],
            'total_cost' => (string) $row['total_cost'],
            'profit' => $row['profit'] === null ? null : (string) $row['profit'],
            'is_final' => (bool) $row['is_final'],
            'invested_so_far' => $row['invested_so_far'] === null ? null : (string) $row['invested_so_far'],
            'revenue_so_far' => $row['revenue_so_far'] === null ? null : (string) $row['revenue_so_far'],
        ];

        if ($canViewUnits) {
            $mapped['show_url'] = route('livestock-units.show', (int) $row['id']);
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function salesRow(array $row, bool $canViewSales): array
    {
        $mapped = [
            'id' => (int) $row['id'],
            'invoice_no' => (string) $row['invoice_no'],
            'sold_on' => $row['sold_on'] === null
                ? null
                : CarbonImmutable::parse((string) $row['sold_on'])->format('d/m/Y'),
            'customer_name' => $row['customer_name'] === null ? null : (string) $row['customer_name'],
            'status' => (string) $row['status'],
            'status_label' => (string) $row['status_label'],
            'subtotal' => (string) $row['subtotal'],
            'discount_total' => (string) $row['discount_total'],
            'total' => (string) $row['total'],
            'returns_total' => (string) $row['returns_total'],
            'current_due' => $row['current_due'] === null ? null : (string) $row['current_due'],
        ];

        if ($canViewSales) {
            $mapped['show_url'] = route('sales.show', (int) $row['id']);
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $totals
     * @return array<string, string>
     */
    private function unitTotals(array $totals): array
    {
        return [
            'revenue' => (string) $totals['revenue'],
            'purchase' => (string) $totals['purchase'],
            'transport' => (string) $totals['transport'],
            'feeding' => (string) $totals['feeding'],
            'treatment' => (string) $totals['treatment'],
            'direct' => (string) $totals['direct'],
            'shared' => (string) $totals['shared'],
            'total_cost' => (string) $totals['total_cost'],
            'output_qty' => (string) $totals['output_qty'],
            'profit' => (string) $totals['profit'],
            'invested' => (string) $totals['invested'],
            'revenue_so_far' => (string) $totals['revenue_so_far'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function sectorOptions(): array
    {
        return SpeciesCategory::options();
    }

    /**
     * @return array<int, string>
     */
    private function unitOptions(): array
    {
        return LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all();
    }

    /**
     * @return array<int, string>
     */
    private function productOptions(): array
    {
        $locale = app()->getLocale();

        return Product::query()
            ->orderBy('name_en')
            ->get(['id', 'name_bn', 'name_en'])
            ->mapWithKeys(static fn (Product $product): array => [
                (int) $product->getKey() => $locale === 'bn' ? $product->name_bn : $product->name_en,
            ])
            ->all();
    }
}
