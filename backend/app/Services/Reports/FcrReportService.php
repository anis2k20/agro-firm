<?php

namespace App\Services\Reports;

use App\Enums\ProductKind;
use App\Enums\UnitEventType;
use App\Models\Feeding;
use App\Models\LivestockUnit;
use App\Models\Production;
use App\Models\SaleItemAllocation;
use App\Models\UnitEvent;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\UnitQuantityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Section 9 FCR: total_feed_kg / weight_gain_kg. Gain = (sold/harvested
 * weight + latest estimated biomass) - initial biomass; missing weight data
 * produces a null FCR (displayed as an em dash).
 */
final class FcrReportService
{
    public function __construct(
        private readonly UnitSectorService $sectors,
        private readonly UnitQuantityService $quantities,
    ) {}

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
                'totals' => $this->emptyTotals(),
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
                'totals' => $this->emptyTotals(),
            ];
        }

        $feedByUnit = array_fill_keys($unitIds, '0.000');
        $feedings = Feeding::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('fed_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('fed_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'quantity']);

        foreach ($feedings as $feeding) {
            $id = (int) $feeding->livestock_unit_id;
            $feedByUnit[$id] = MoneyMath::add($feedByUnit[$id], (string) $feeding->quantity, MoneyMath::QUANTITY_SCALE);
        }

        $events = UnitEvent::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get(['id', 'livestock_unit_id', 'type', 'occurred_on', 'quantity', 'weight_kg', 'voided_at']);

        /** @var array<int, Collection<int, UnitEvent>> $eventsByUnit */
        $eventsByUnit = $events->groupBy('livestock_unit_id');

        $fishByUnit = array_fill_keys($unitIds, '0.000');
        $productions = Production::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->whereHas('product', fn (Builder $query) => $query->where('kind', ProductKind::Fish->value))
            ->when($filters->dateFrom !== null, fn (Builder $query) => $query->whereDate('produced_on', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $query) => $query->whereDate('produced_on', '<=', $filters->dateTo))
            ->get(['livestock_unit_id', 'quantity']);

        foreach ($productions as $production) {
            $id = (int) $production->livestock_unit_id;
            $fishByUnit[$id] = MoneyMath::add($fishByUnit[$id], (string) $production->quantity, MoneyMath::QUANTITY_SCALE);
        }

        $directAllocations = SaleItemAllocation::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereHas('saleItem', function (Builder $query) use ($filters): void {
                $query->whereNotNull('livestock_unit_id')
                    ->whereHas('sale', function (Builder $saleQuery) use ($filters): void {
                        if ($filters->dateFrom !== null) {
                            $saleQuery->whereDate('sold_on', '>=', $filters->dateFrom);
                        }

                        if ($filters->dateTo !== null) {
                            $saleQuery->whereDate('sold_on', '<=', $filters->dateTo);
                        }
                    });
            })
            ->with(['saleItem:id,base_qty,weight_kg,livestock_unit_id'])
            ->get(['id', 'sale_item_id', 'livestock_unit_id', 'quantity']);

        $saleWeightByUnit = array_fill_keys($unitIds, '0.000');
        $missingWeight = [];

        foreach ($units as $unit) {
            $missingWeight[(int) $unit->getKey()] = false;
        }

        foreach ($directAllocations as $allocation) {
            $unitId = (int) $allocation->livestock_unit_id;
            $saleItem = $allocation->saleItem;

            if ($saleItem === null) {
                continue;
            }

            if ($saleItem->weight_kg !== null && bccomp((string) $saleItem->base_qty, '0', MoneyMath::QUANTITY_SCALE) > 0) {
                $weight = MoneyMath::mul(
                    MoneyMath::div((string) $saleItem->weight_kg, (string) $saleItem->base_qty, 8),
                    (string) $allocation->quantity,
                    6,
                );
                $saleWeightByUnit[$unitId] = MoneyMath::add(
                    $saleWeightByUnit[$unitId],
                    MoneyMath::round($weight, MoneyMath::QUANTITY_SCALE),
                    MoneyMath::QUANTITY_SCALE,
                );
            } else {
                $missingWeight[$unitId] = true;
            }
        }

        $rows = [];

        foreach ($units as $unit) {
            $unitId = (int) $unit->getKey();
            /** @var Collection<int, UnitEvent> $unitEvents */
            $unitEvents = $eventsByUnit->get($unitId, collect());

            $latestWeight = null;

            foreach ($unitEvents as $event) {
                $type = $event->type instanceof UnitEventType ? $event->type : UnitEventType::from((string) $event->type);

                if ($type !== UnitEventType::Weight || $event->weight_kg === null) {
                    continue;
                }

                if ($filters->dateTo !== null && (string) $event->occurred_on?->toDateString() > $filters->dateTo) {
                    continue;
                }

                $latestWeight = (string) $event->weight_kg;
            }

            $initial = $this->initialBiomass($unit, $unitEvents);
            $eventsAsOf = $filters->dateTo === null
                ? $unitEvents
                : $unitEvents->filter(static fn (UnitEvent $event): bool => (string) $event->occurred_on?->toDateString() <= $filters->dateTo);

            $alive = $this->quantities->currentQuantityFromEvents($eventsAsOf);

            $estimated = null;

            if ($latestWeight !== null) {
                $estimated = MoneyMath::round(
                    MoneyMath::mul($alive, $latestWeight, 6),
                    MoneyMath::QUANTITY_SCALE,
                );
            } elseif (bccomp($alive, '0', MoneyMath::QUANTITY_SCALE) === 0) {
                $estimated = '0.000';
            }

            $soldWeight = MoneyMath::add($fishByUnit[$unitId], $saleWeightByUnit[$unitId], MoneyMath::QUANTITY_SCALE);

            $incomplete = $initial === null
                || $estimated === null
                || ($missingWeight[$unitId] && $latestWeight === null);

            if ($missingWeight[$unitId] && $latestWeight !== null) {
                foreach ($directAllocations as $allocation) {
                    if ((int) $allocation->livestock_unit_id !== $unitId
                        || $allocation->saleItem === null
                        || $allocation->saleItem->weight_kg !== null) {
                        continue;
                    }

                    $soldWeight = MoneyMath::add(
                        $soldWeight,
                        MoneyMath::round(
                            MoneyMath::mul((string) $allocation->quantity, $latestWeight, 6),
                            MoneyMath::QUANTITY_SCALE,
                        ),
                        MoneyMath::QUANTITY_SCALE,
                    );
                }
            }

            $gain = null;
            $fcr = null;

            if (! $incomplete && $initial !== null && $estimated !== null) {
                $gain = MoneyMath::sub(
                    MoneyMath::add($soldWeight, $estimated, MoneyMath::QUANTITY_SCALE),
                    $initial,
                    MoneyMath::QUANTITY_SCALE,
                );

                if (bccomp($gain, '0', MoneyMath::QUANTITY_SCALE) > 0) {
                    $fcr = MoneyMath::round(
                        MoneyMath::div($feedByUnit[$unitId], $gain, 8),
                        2,
                    );
                }
            }

            $statusLabel = $unit->status?->label();

            $rows[] = [
                'id' => $unitId,
                'code' => $unit->code,
                'sector' => $this->sectors->value($unit),
                'sector_label' => $this->sectors->label($unit),
                'status_label' => $statusLabel,
                'feed_kg' => $feedByUnit[$unitId],
                'initial_biomass' => $initial,
                'sold_weight' => $soldWeight,
                'estimated_biomass' => $estimated,
                'alive_qty' => $alive,
                'latest_avg_weight' => $latestWeight,
                'gain' => $gain,
                'fcr' => $fcr,
                'has_weight_data' => $gain !== null,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => $this->totals($rows),
        ];
    }

    /**
     * @param  Collection<int, UnitEvent>  $events
     */
    private function initialBiomass(LivestockUnit $unit, Collection $events): ?string
    {
        $initial = '0.000';
        $hasStockingWeight = false;

        foreach ($unit->stockings as $stocking) {
            if ($stocking->avg_weight_g === null) {
                continue;
            }

            $hasStockingWeight = true;
            $initial = MoneyMath::add(
                $initial,
                MoneyMath::mul(
                    (string) $stocking->quantity,
                    MoneyMath::div((string) $stocking->avg_weight_g, '1000', 8),
                    6,
                ),
                MoneyMath::QUANTITY_SCALE,
            );
        }

        if ($hasStockingWeight) {
            return MoneyMath::round($initial, MoneyMath::QUANTITY_SCALE);
        }

        foreach ($events as $event) {
            $type = $event->type instanceof UnitEventType ? $event->type : UnitEventType::from((string) $event->type);

            if (($type === UnitEventType::Purchase || $type === UnitEventType::Birth) && $event->weight_kg !== null) {
                return MoneyMath::round((string) $event->weight_kg, MoneyMath::QUANTITY_SCALE);
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, string|null>
     */
    private function totals(array $rows): array
    {
        $feed = '0.000';
        $gain = '0.000';
        $complete = true;

        foreach ($rows as $row) {
            $feed = MoneyMath::add($feed, (string) $row['feed_kg'], MoneyMath::QUANTITY_SCALE);

            if ($row['gain'] === null) {
                $complete = false;
            } else {
                $gain = MoneyMath::add($gain, (string) $row['gain'], MoneyMath::QUANTITY_SCALE);
            }
        }

        $fcr = null;

        if ($complete && $rows !== [] && bccomp($gain, '0', MoneyMath::QUANTITY_SCALE) > 0) {
            $fcr = MoneyMath::round(MoneyMath::div($feed, $gain, 8), 2);
        }

        return [
            'feed_kg' => $feed,
            'gain' => $gain,
            'fcr' => $fcr,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function emptyTotals(): array
    {
        return [
            'feed_kg' => '0.000',
            'gain' => '0.000',
            'fcr' => null,
        ];
    }
}
