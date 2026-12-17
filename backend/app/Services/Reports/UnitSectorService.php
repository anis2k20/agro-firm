<?php

namespace App\Services\Reports;

use App\Enums\SpeciesCategory;
use App\Models\LivestockUnit;

/**
 * R6/R7: a unit's sector is its species category. Pond-cycle units may have a
 * null species, so the first stocked species category is used as fallback.
 */
final class UnitSectorService
{
    public function value(LivestockUnit $unit): ?string
    {
        $unit->loadMissing(['species', 'stockings.species']);

        if ($unit->species?->category instanceof SpeciesCategory) {
            return $unit->species->category->value;
        }

        foreach ($unit->stockings as $stocking) {
            if ($stocking->species?->category instanceof SpeciesCategory) {
                return $stocking->species->category->value;
            }
        }

        return null;
    }

    /**
     * Units that belong to a sector, including pond cycles whose species is
     * null but whose stockings carry the sector's species category.
     *
     * @return list<int>
     */
    public function unitIdsInSector(SpeciesCategory $sector): array
    {
        return LivestockUnit::query()
            ->where(function ($query) use ($sector): void {
                $query->whereHas('species', fn ($species) => $species->where('category', $sector->value))
                    ->orWhere(function ($fallback) use ($sector): void {
                        $fallback->whereNull('species_id')
                            ->whereHas('stockings.species', fn ($species) => $species->where('category', $sector->value));
                    });
            })
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Null means no unit/sector restriction; an empty list means no unit can
     * match the combined filter.
     *
     * @return list<int>|null
     */
    public function allowedUnitIds(ReportFilters $filters): ?array
    {
        if ($filters->unitId === null && $filters->sector === null) {
            return null;
        }

        if ($filters->sector === null) {
            return [$filters->unitId];
        }

        $sectorIds = $this->unitIdsInSector($filters->sector);

        if ($filters->unitId === null) {
            return $sectorIds;
        }

        return in_array($filters->unitId, $sectorIds, true) ? [$filters->unitId] : [];
    }

    public function label(LivestockUnit $unit): string
    {
        $value = $this->value($unit);

        return $value !== null ? __('admin.enums.'.$value) : __('admin.reports.unassigned_sector');
    }
}
