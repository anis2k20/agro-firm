<?php

namespace App\Services\Accounting;

use App\Models\Customer;

/**
 * R13 credit check needs the customer's open due. Since M8 the append-only
 * customer ledger is the source of truth (R14), so this delegates to it.
 * Callers lock the customer row so parallel sales serialize.
 */
final class CustomerDueService
{
    public function __construct(private readonly CustomerLedgerService $ledger) {}

    public function currentDue(Customer $customer): string
    {
        return $this->ledger->currentDue($customer);
    }
}
