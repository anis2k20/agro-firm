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
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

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

    public function units(Request $request): View
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);

        return view('admin.reports.units', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->units->report($filters),
            'canSeeCosts' => true,
        ]));
    }

    public function sectors(Request $request): View
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);

        return view('admin.reports.sectors', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->sectors->report($filters),
            'canSeeCosts' => true,
        ]));
    }

    public function farm(Request $request): View
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);

        return view('admin.reports.farm', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->farm->report($filters),
            'canSeeCosts' => true,
        ]));
    }

    public function usage(Request $request): View
    {
        $this->ensureCan($request, 'reports.operational');
        $filters = ReportFilters::fromRequest($request);
        $canSeeCosts = $request->user()->can('reports.profit');

        return view('admin.reports.usage', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->usage->report($filters, $canSeeCosts),
            'canSeeCosts' => $canSeeCosts,
        ]));
    }

    public function fcr(Request $request): View
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);

        return view('admin.reports.fcr', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->fcr->report($filters),
            'canSeeCosts' => true,
        ]));
    }

    public function mortality(Request $request): View
    {
        $this->ensureCan($request, 'reports.operational');
        $filters = ReportFilters::fromRequest($request);

        return view('admin.reports.mortality', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->mortality->report($filters),
            'canSeeCosts' => false,
        ]));
    }

    public function dues(Request $request): View
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);
        $canSeeCreditLimit = $request->user()->can('customers.credit_limit');

        return view('admin.reports.dues', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->dues->report($filters, $canSeeCreditLimit),
            'canSeeCosts' => true,
        ]));
    }

    public function sales(Request $request): View
    {
        $this->ensureCan($request, 'reports.profit');
        $filters = ReportFilters::fromRequest($request);

        return view('admin.reports.sales', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->sales->report($filters),
            'canSeeCosts' => true,
        ]));
    }

    public function stock(Request $request): View
    {
        $this->ensureCan($request, 'reports.operational');
        $filters = ReportFilters::fromRequest($request);
        $canSeeCosts = $request->user()->can('reports.profit');

        return view('admin.reports.stock', array_merge($this->filterOptions(), [
            'filters' => $filters,
            'report' => $this->stock->report($filters, $canSeeCosts),
            'canSeeCosts' => $canSeeCosts,
        ]));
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
     *   sectorOptions: array<string, string>,
     *   unitOptions: array<int, string>,
     *   productOptions: array<int, string>,
     *   itemTypeOptions: array<string, string>
     * }
     */
    private function filterOptions(): array
    {
        $locale = app()->getLocale();

        $productOptions = Product::query()
            ->orderBy('name_en')
            ->get(['id', 'name_bn', 'name_en'])
            ->mapWithKeys(static fn (Product $product): array => [
                (int) $product->getKey() => $locale === 'bn' ? $product->name_bn : $product->name_en,
            ])
            ->all();

        return [
            'sectorOptions' => SpeciesCategory::options(),
            'unitOptions' => LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all(),
            'productOptions' => $productOptions,
            'itemTypeOptions' => ItemType::options(),
        ];
    }
}
