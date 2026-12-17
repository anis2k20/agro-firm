<?php

namespace App\Services\Accounting;

use App\Enums\LedgerEntryType;
use App\Enums\RefundMethod;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Voucher;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * R14: append-only customer ledger. Sale -> debit total; payments and due
 * collections -> credit; return adjusted to due -> credit; cancellation ->
 * credit; manual adjustment either side. Due = SUM(debit - credit).
 */
final class CustomerLedgerService
{
    public function currentDue(Customer $customer): string
    {
        $entries = CustomerLedger::query()
            ->where('customer_id', $customer->getKey())
            ->orderBy('id')
            ->get(['debit', 'credit']);

        $due = '0.00';

        foreach ($entries as $entry) {
            $due = MoneyMath::add($due, (string) $entry->debit, MoneyMath::MONEY_SCALE);
            $due = MoneyMath::sub($due, (string) $entry->credit, MoneyMath::MONEY_SCALE);
        }

        return $due;
    }

    public function debit(
        Customer $customer,
        LedgerEntryType $type,
        string $date,
        string $amount,
        ?Model $reference = null,
        ?string $note = null,
    ): CustomerLedger {
        $amount = MoneyMath::money($amount);

        if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) < 0) {
            throw new InvalidArgumentException('Ledger debit cannot be negative.');
        }

        return $this->append($customer, $type, $date, $amount, '0.00', $reference, $note);
    }

    public function credit(
        Customer $customer,
        LedgerEntryType $type,
        string $date,
        string $amount,
        ?Model $reference = null,
        ?string $note = null,
    ): CustomerLedger {
        $amount = MoneyMath::money($amount);

        if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) < 0) {
            throw new InvalidArgumentException('Ledger credit cannot be negative.');
        }

        return $this->append($customer, $type, $date, '0.00', $amount, $reference, $note);
    }

    /**
     * Open amount of one invoice: total minus non-reversed payments linked to
     * the sale and return adjustments credited against it. Used by due
     * collection auto-allocation and cancellation.
     */
    public function saleOutstanding(Sale $sale): string
    {
        $outstanding = MoneyMath::money((string) $sale->total);

        $payments = Payment::query()
            ->where('sale_id', $sale->getKey())
            ->whereNull('reversed_at')
            ->pluck('amount');

        foreach ($payments as $amount) {
            $outstanding = MoneyMath::sub($outstanding, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        $returns = SaleReturn::query()
            ->where('sale_id', $sale->getKey())
            ->where('refund_method', RefundMethod::AdjustDue->value)
            ->pluck('total');

        foreach ($returns as $amount) {
            $outstanding = MoneyMath::sub($outstanding, (string) $amount, MoneyMath::MONEY_SCALE);
        }

        return bccomp($outstanding, '0', MoneyMath::MONEY_SCALE) < 0 ? '0.00' : $outstanding;
    }

    public function voucherBalance(Voucher $voucher): string
    {
        return app(VoucherService::class)->balance($voucher);
    }

    private function append(
        Customer $customer,
        LedgerEntryType $type,
        string $date,
        string $debit,
        string $credit,
        ?Model $reference,
        ?string $note,
    ): CustomerLedger {
        $previous = $this->currentDue($customer);

        $balanceAfter = MoneyMath::sub(
            MoneyMath::add($previous, $debit, MoneyMath::MONEY_SCALE),
            $credit,
            MoneyMath::MONEY_SCALE,
        );

        $entry = CustomerLedger::create([
            'customer_id' => $customer->getKey(),
            'entry_type' => $type->value,
            'entry_date' => $date,
            'debit' => $debit,
            'credit' => $credit,
            'balance_after' => $balanceAfter,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'created_by' => auth()->id(),
        ]);

        AuditLogger::log(
            'customer_ledger.created',
            $entry,
            [],
            array_intersect_key($entry->getAttributes(), array_flip($entry->getFillable())),
        );

        return $entry;
    }
}
