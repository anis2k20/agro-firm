<?php

namespace App\Services\Reports;

use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\UnitEvent;
use App\Models\UnitStocking;
use App\Services\Accounting\MoneyMath;
use Illuminate\Database\Eloquent\Builder;

/**
 * Section 9 mortality rate: deaths / (initial + purchased + born) * 100.
 */
final class MortalityReportService
{
    public function __construct(private readonly UnitSectorService $sectors) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   totals: array<string, string|null>
     * }
     */
    public function report(ReportFilters $filters): array
    {
        $allowedUnitIds = $this->sectors->allowedUnitIds($filters);

        if ($allowedUnitIds === []) {
            return [
                'rows' => [],
                'totals' => $this->totals([]),
            ];
        }

        $units = LivestockUnit::query()
            ->with(['species', 'stockings.species'])
            ->when($allowedUnitIds !== null, fn (Builder $query) => $query->whereIn('id', $allowedUnitIds))
            ->orderBy('code')
            ->orderBy('id')
            ->get();

        $unitIds = $units->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        if ($unitIds === []) {
            return [
                'rows' => [],
                'totals' => $this->totals([]),
            ];
        }

        $initial = $this->emptyQtyBucket($unitIds);
        $purchased = $this->emptyQtyBucket($unitIds);
        $born = $this->emptyQtyBucket($unitIds);
        $deaths = $this->emptyQtyBucket($unitIds);

        $stockings = UnitStocking::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('stocked_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('stocked_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'quantity']);

        foreach ($stockings as $stocking) {
            $id = (int) $stocking->livestock_unit_id;
            $initial[$id] = MoneyMath::add($initial[$id], (string) $stocking->quantity, MoneyMath::QUANTITY_SCALE);
        }

        $events = UnitEvent::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->whereIn('type', [
                UnitEventType::Purchase->value,
                UnitEventType::Birth->value,
                UnitEventType::Death->value,
            ])
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('occurred_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('occurred_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'type', 'quantity']);

        foreach ($events as $event) {
            $id = (int) $event->livestock_unit_id;
            $type = $event->type instanceof UnitEventType ? $event->type : UnitEventType::from((string) $event->type);
            $quantity = $event->quantity === null ? '0.000' : (string) $event->quantity;

            if ($type === UnitEventType::Purchase) {
                $purchased[$id] = MoneyMath::add($purchased[$id], $quantity, MoneyMath::QUANTITY_SCALE);
            } elseif ($type === UnitEventType::Birth) {
                $born[$id] = MoneyMath::add($born[$id], $quantity, MoneyMath::QUANTITY_SCALE);
            } elseif ($type === UnitEventType::Death) {
                $deaths[$id] = MoneyMath::add($deaths[$id], $quantity, MoneyMath::QUANTITY_SCALE);
            }
        }

        $rows = [];

        foreach ($units as $unit) {
            $id = (int) $unit->getKey();
            $denominator = MoneyMath::add(
                MoneyMath::add($initial[$id], $purchased[$id], MoneyMath::QUANTITY_SCALE),
                $born[$id],
                MoneyMath::QUANTITY_SCALE,
            );

            $rows[] = [
                'id' => $id,
                'code' => $unit->code,
                'sector' => $this->sectors->value($unit),
                'sector_label' => $this->sectors->label($unit),
                'status_label' => $unit->status?->label(),
                'initial' => $initial[$id],
                'purchased' => $purchased[$id],
                'born' => $born[$id],
                'deaths' => $deaths[$id],
                'denominator' => $denominator,
                'rate' => $this->rate($deaths[$id], $denominator),
            ];
        }

        return [
            'rows' => $rows,
            'totals' => $this->totals($rows),
        ];
    }

    private function rate(string $deaths, string $denominator): ?string
    {
        if (bccomp($denominator, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
            return null;
        }

        return MoneyMath::round(
            MoneyMath::div(
                MoneyMath::mul($deaths, '100', 8),
                $denominator,
                8,
            ),
            2,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, string|null>
     */
    private function totals(array $rows): array
    {
        $totals = [
            'initial' => '0.000',
            'purchased' => '0.000',
            'born' => '0.000',
            'deaths' => '0.000',
            'denominator' => '0.000',
            'rate' => null,
        ];

        foreach ($rows as $row) {
            $totals['initial'] = MoneyMath::add($totals['initial'], (string) $row['initial'], MoneyMath::QUANTITY_SCALE);
            $totals['purchased'] = MoneyMath::add($totals['purchased'], (string) $row['purchased'], MoneyMath::QUANTITY_SCALE);
            $totals['born'] = MoneyMath::add($totals['born'], (string) $row['born'], MoneyMath::QUANTITY_SCALE);
            $totals['deaths'] = MoneyMath::add($totals['deaths'], (string) $row['deaths'], MoneyMath::QUANTITY_SCALE);
            $totals['denominator'] = MoneyMath::add($totals['denominator'], (string) $row['denominator'], MoneyMath::QUANTITY_SCALE);
        }

        $totals['rate'] = $this->rate($totals['deaths'], $totals['denominator']);

        return $totals;
    }

    /**
     * @param  list<int>  $unitIds
     * @return array<int, string>
     */
    private function emptyQtyBucket(array $unitIds): array
    {
        $bucket = [];

        foreach ($unitIds as $id) {
            $bucket[$id] = '0.000';
        }

        return $bucket;
    }
}
