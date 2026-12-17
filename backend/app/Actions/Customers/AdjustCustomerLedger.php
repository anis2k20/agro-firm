<?php

namespace App\Actions\Customers;

use App\Enums\LedgerEntryType;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\MoneyMath;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R14: manual ledger adjustment (Owner only) on either side.
 */
final class AdjustCustomerLedger
{
    public function __construct(private readonly CustomerLedgerService $ledger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): CustomerLedger
    {
        return DB::transaction(function () use ($data): CustomerLedger {
            $customer = Customer::query()
                ->whereKey((int) $data['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $amount = MoneyMath::money((string) $data['amount']);

            if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('admin.customers.errors.adjustment_amount_required'),
                ]);
            }

            $direction = (string) $data['direction'];
            $date = (string) $data['entry_date'];
            $note = (string) $data['note'];

            $entry = $direction === 'debit'
                ? $this->ledger->debit($customer, LedgerEntryType::Adjustment, $date, $amount, null, $note)
                : $this->ledger->credit($customer, LedgerEntryType::Adjustment, $date, $amount, null, $note);

            AuditLogger::log(
                'customer_ledger.adjusted',
                $entry,
                [],
                [
                    'customer_id' => $customer->getKey(),
                    'direction' => $direction,
                    'amount' => $amount,
                    'entry_date' => $date,
                    'note' => $note,
                    'balance_after' => (string) $entry->balance_after,
                ],
            );

            return $entry;
        });
    }
}
