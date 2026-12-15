<?php

namespace App\Services\Livestock;

use App\Models\LivestockUnit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class UnitAgeService
{
    /**
     * Age is computed from dob (individual animals) or started_on (batch/pond),
     * stopping at closed_on when the unit is closed.
     *
     * @return array{months: int, days: int, years: int, total_days: int}
     */
    public function forUnit(LivestockUnit $unit, ?CarbonInterface $asOf = null): array
    {
        $startValue = $unit->dob ?? $unit->started_on;

        if ($startValue === null) {
            return ['months' => 0, 'days' => 0, 'years' => 0, 'total_days' => 0];
        }

        $start = CarbonImmutable::parse($startValue)->startOfDay();
        $endSource = $unit->closed_on ?? ($asOf ?? now());
        $end = CarbonImmutable::parse($endSource)->startOfDay();

        if ($end->lt($start)) {
            return ['months' => 0, 'days' => 0, 'years' => 0, 'total_days' => 0];
        }

        $diff = $start->diff($end);
        $months = ($diff->y * 12) + $diff->m;

        return [
            'months' => $months,
            'days' => $diff->d,
            'years' => $diff->y,
            'total_days' => (int) $start->diffInDays($end),
        ];
    }
}
