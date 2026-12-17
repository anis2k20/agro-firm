<?php

namespace App\Services\Reports;

use App\Enums\SpeciesCategory;

/**
 * Section 9 sector report: per-unit rows grouped by sector with sector totals.
 */
final class SectorReportService
{
    public function __construct(private readonly UnitReportService $units) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   groups: list<array{value: string, label: string, rows: list<array<string, mixed>>, totals: array<string, string>}>,
     *   totals: array<string, string>,
     *   shared: array{by_unit: array<int, string>, unallocated: string, allocated: string, total_shared: string}
     * }
     */
    public function report(ReportFilters $filters): array
    {
        $unitReport = $this->units->report($filters);
        $buckets = [];

        foreach (SpeciesCategory::cases() as $case) {
            $buckets[$case->value] = [];
        }

        $buckets['unassigned'] = [];

        foreach ($unitReport['rows'] as $row) {
            $key = $row['sector'] ?? 'unassigned';
            $buckets[$key][] = $row;
        }

        $groups = [];

        foreach ($buckets as $key => $rows) {
            if ($rows === []) {
                continue;
            }

            $groups[] = [
                'value' => $key,
                'label' => $key === 'unassigned'
                    ? __('admin.reports.unassigned_sector')
                    : SpeciesCategory::from($key)->label(),
                'rows' => $rows,
                'totals' => $this->units->summarize($rows),
            ];
        }

        return [
            'rows' => $unitReport['rows'],
            'groups' => $groups,
            'totals' => $unitReport['totals'],
            'shared' => $unitReport['shared'],
        ];
    }
}
