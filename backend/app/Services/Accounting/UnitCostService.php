<?php

namespace App\Services\Accounting;

use App\Enums\UnitEventType;
use App\Models\Expense;
use App\Models\Feeding;
use App\Models\LivestockUnit;
use App\Models\Treatment;
use App\Models\UnitEvent;

/**
 * M5 unit Costs tab: aggregates the direct costs attributed to one unit.
 * Shared-cost sector spreading is a report concern (M9).
 */
final class UnitCostService
{
    /**
     * @return array{purchase: string, transport: string, feeding: string, treatment: string, direct_expenses: string, total: string}
     */
    public function summary(LivestockUnit $unit): array
    {
        $purchase = '0.00';
        $transport = '0.00';

        $purchaseEvents = UnitEvent::query()
            ->where('livestock_unit_id', $unit->getKey())
            ->whereNull('voided_at')
            ->where('type', UnitEventType::Purchase->value)
            ->get(['amount', 'transport_cost']);

        foreach ($purchaseEvents as $event) {
            $purchase = MoneyMath::add($purchase, (string) $event->amount, MoneyMath::MONEY_SCALE);
            $transport = MoneyMath::add($transport, (string) $event->transport_cost, MoneyMath::MONEY_SCALE);
        }

        $feeding = '0.00';
        $feedings = Feeding::query()
            ->where('livestock_unit_id', $unit->getKey())
            ->whereNull('voided_at')
            ->pluck('total_cost');

        foreach ($feedings as $totalCost) {
            $feeding = MoneyMath::add($feeding, (string) $totalCost, MoneyMath::MONEY_SCALE);
        }

        $treatment = '0.00';
        $treatments = Treatment::query()
            ->where('livestock_unit_id', $unit->getKey())
            ->whereNull('voided_at')
            ->pluck('total_cost');

        foreach ($treatments as $totalCost) {
            $treatment = MoneyMath::add($treatment, (string) $totalCost, MoneyMath::MONEY_SCALE);
        }

        $directExpenses = '0.00';
        $expenses = Expense::query()
            ->where('livestock_unit_id', $unit->getKey())
            ->whereNull('voided_at')
            ->where('is_shared', false)
            ->pluck('amount');

        foreach ($expenses as $amount) {
            $directExpenses = MoneyMath::add($directExpenses, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        $total = '0.00';
        foreach ([$purchase, $transport, $feeding, $treatment, $directExpenses] as $line) {
            $total = MoneyMath::add($total, $line, MoneyMath::MONEY_SCALE);
        }

        return [
            'purchase' => $purchase,
            'transport' => $transport,
            'feeding' => $feeding,
            'treatment' => $treatment,
            'direct_expenses' => $directExpenses,
            'total' => $total,
        ];
    }
}
