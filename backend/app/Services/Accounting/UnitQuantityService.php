<?php

namespace App\Services\Accounting;

use App\Enums\LivestockStatus;
use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\UnitEvent;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * R5: current_quantity = SUM(inflow purchase/birth) - SUM(outflow death/sale/cull).
 * Weight, transfer and adjustment events do not change unit quantity.
 */
final class UnitQuantityService
{
    /**
     * @param  Collection<int, UnitEvent>  $events
     */
    public function currentQuantityFromEvents(Collection $events): string
    {
        $total = '0.000';

        foreach ($events as $event) {
            $type = $event->type instanceof UnitEventType
                ? $event->type
                : UnitEventType::from((string) $event->type);

            if (! $type->isInflow() && ! $type->isOutflow()) {
                continue;
            }

            if ($event->voided_at !== null) {
                continue;
            }

            $quantity = $event->quantity;
            if ($quantity === null || $quantity === '') {
                continue;
            }

            $total = $type->isInflow()
                ? bcadd($total, (string) $quantity, 3)
                : bcsub($total, (string) $quantity, 3);
        }

        return $total;
    }

    public function currentQuantity(LivestockUnit $unit): string
    {
        $events = UnitEvent::query()
            ->where('livestock_unit_id', $unit->getKey())
            ->whereNull('voided_at')
            ->get(['type', 'quantity', 'voided_at']);

        return $this->currentQuantityFromEvents($events);
    }

    public function assertOutflowAllowed(LivestockUnit $unit, UnitEventType $type, ?string $quantity): void
    {
        if (! $type->isOutflow() || $quantity === null || $quantity === '') {
            return;
        }

        $available = $this->currentQuantity($unit);
        $remaining = bcsub($available, $quantity, 3);

        if (bccomp($remaining, '0', 3) < 0) {
            throw ValidationException::withMessages([
                'quantity' => __('admin.livestock.errors.negative_quantity', [
                    'available' => $available,
                    'requested' => $quantity,
                ]),
            ]);
        }
    }

    public function statusForEvents(LivestockUnit $unit, Collection $events): LivestockStatus
    {
        $currentStatus = $unit->status instanceof LivestockStatus
            ? $unit->status
            : LivestockStatus::from((string) $unit->status);

        if ($currentStatus === LivestockStatus::Closed) {
            return LivestockStatus::Closed;
        }

        $hasSale = $events->contains(function (UnitEvent $event): bool {
            $type = $event->type instanceof UnitEventType
                ? $event->type
                : UnitEventType::from((string) $event->type);

            return $type === UnitEventType::Sale && $event->voided_at === null;
        });

        if (! $hasSale) {
            return LivestockStatus::Running;
        }

        return bccomp($this->currentQuantityFromEvents($events), '0', 3) <= 0
            ? LivestockStatus::SoldOut
            : LivestockStatus::PartiallySold;
    }

    public function syncStatus(LivestockUnit $unit): LivestockStatus
    {
        $events = UnitEvent::query()
            ->where('livestock_unit_id', $unit->getKey())
            ->get(['type', 'quantity', 'voided_at']);

        $status = $this->statusForEvents($unit, $events);

        if ($unit->status !== $status) {
            $unit->status = $status;
            $unit->save();
        }

        return $status;
    }
}
