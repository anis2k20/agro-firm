<?php

namespace App\Actions\Customers;

use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\MoneyMath;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R14: a due collection credits the customer ledger and auto-allocates to the
 * oldest unpaid completed invoices — one payment row per invoice.
 */
final class CollectDue
{
    public function __construct(private readonly CustomerLedgerService $ledger) {}

    /**
     * @param  array<string, mixed>  $data
     * @return list<Payment>
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $customer = Customer::query()
                ->whereKey((int) $data['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $amount = MoneyMath::money((string) $data['amount']);

            if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('admin.sales.errors.payment_amount_required'),
                ]);
            }

            $currentDue = $this->ledger->currentDue($customer);

            if (bccomp($amount, $currentDue, MoneyMath::MONEY_SCALE) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __('admin.customers.errors.collect_above_due', [
                        'due' => $currentDue,
                        'requested' => $amount,
                    ]),
                ]);
            }

            $paidOn = (string) ($data['paid_on'] ?? now()->toDateString());
            $method = PaymentMethod::from((string) $data['method']);
            $reference = isset($data['reference']) && $data['reference'] !== ''
                ? (string) $data['reference']
                : null;

            $sales = Sale::query()
                ->where('customer_id', $customer->getKey())
                ->where('status', SaleStatus::Completed->value)
                ->orderBy('sold_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $remaining = $amount;
            $payments = [];

            foreach ($sales as $sale) {
                if (bccomp($remaining, '0', MoneyMath::MONEY_SCALE) <= 0) {
                    break;
                }

                $outstanding = $this->ledger->saleOutstanding($sale);

                if (bccomp($outstanding, '0', MoneyMath::MONEY_SCALE) <= 0) {
                    continue;
                }

                $allocation = bccomp($remaining, $outstanding, MoneyMath::MONEY_SCALE) <= 0
                    ? $remaining
                    : $outstanding;

                $payment = Payment::create([
                    'sale_id' => $sale->getKey(),
                    'customer_id' => $customer->getKey(),
                    'type' => PaymentType::DueCollection->value,
                    'method' => $method->value,
                    'amount' => $allocation,
                    'paid_on' => $paidOn,
                    'reference' => $reference,
                ]);

                $this->ledger->credit(
                    $customer,
                    LedgerEntryType::Payment,
                    $paidOn,
                    $allocation,
                    $payment,
                    __('admin.customers.ledger_due_note', ['no' => $sale->invoice_no]),
                );

                AuditLogger::log(
                    'payments.due_collected',
                    $payment,
                    [],
                    array_intersect_key($payment->getAttributes(), array_flip($payment->getFillable())),
                );

                $payments[] = $payment;
                $remaining = MoneyMath::sub($remaining, $allocation, MoneyMath::MONEY_SCALE);
            }

            if (bccomp($remaining, '0', MoneyMath::MONEY_SCALE) > 0) {
                $payment = Payment::create([
                    'sale_id' => null,
                    'customer_id' => $customer->getKey(),
                    'type' => PaymentType::DueCollection->value,
                    'method' => $method->value,
                    'amount' => $remaining,
                    'paid_on' => $paidOn,
                    'reference' => $reference,
                ]);

                $this->ledger->credit(
                    $customer,
                    LedgerEntryType::Payment,
                    $paidOn,
                    $remaining,
                    $payment,
                    __('admin.customers.ledger_due_unallocated_note'),
                );

                AuditLogger::log(
                    'payments.due_collected',
                    $payment,
                    [],
                    array_intersect_key($payment->getAttributes(), array_flip($payment->getFillable())),
                );

                $payments[] = $payment;
            }

            return $payments;
        });
    }
}
