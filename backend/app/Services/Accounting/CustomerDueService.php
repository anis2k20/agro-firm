<?php

namespace App\Services\Accounting;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Sale;

/**
 * R13 credit check needs the customer's open due. Until M8 introduces the
 * append-only customer ledger, the open due is the sum of the completed sales'
 * due_amount rows. Callers lock the customer row so parallel sales serialize.
 */
final class CustomerDueService
{
    public function currentDue(Customer $customer): string
    {
        $due = '0.00';

        $amounts = Sale::query()
            ->where('customer_id', $customer->getKey())
            ->where('status', SaleStatus::Completed->value)
            ->pluck('due_amount');

        foreach ($amounts as $amount) {
            $due = MoneyMath::add($due, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        return $due;
    }
}
