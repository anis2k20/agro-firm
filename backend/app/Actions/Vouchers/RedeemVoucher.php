<?php

namespace App\Actions\Vouchers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\VoucherStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\VoucherService;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R15: redeems a voucher inside the sale transaction. The voucher is locked,
 * must be active, unexpired, belong to the same customer, and the amount must
 * not exceed its balance or the sale due. Creates payments(method=voucher)
 * and voucher_redemptions.
 */
final class RedeemVoucher
{
    public function __construct(
        private readonly VoucherService $vouchers,
        private readonly CustomerLedgerService $ledger,
    ) {}

    public function handle(
        Voucher $voucher,
        Sale $sale,
        Customer $customer,
        string $amount,
        string $paidOn,
        string $errorKey = 'payments',
    ): Payment {
        return DB::transaction(function () use ($voucher, $sale, $customer, $amount, $paidOn, $errorKey): Payment {
            $locked = Voucher::query()
                ->whereKey($voucher->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VoucherStatus::Active) {
                throw ValidationException::withMessages([
                    $errorKey => __('admin.vouchers.errors.not_active'),
                ]);
            }

            if ($locked->expires_on !== null && $locked->expires_on->toDateString() < $paidOn) {
                throw ValidationException::withMessages([
                    $errorKey => __('admin.vouchers.errors.expired', [
                        'date' => $locked->expires_on->format('d/m/Y'),
                    ]),
                ]);
            }

            if ((int) $locked->customer_id !== (int) $customer->getKey()) {
                throw ValidationException::withMessages([
                    $errorKey => __('admin.vouchers.errors.wrong_customer'),
                ]);
            }

            $amount = MoneyMath::money($amount);

            if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) <= 0) {
                throw ValidationException::withMessages([
                    $errorKey => __('admin.sales.errors.payment_amount_required'),
                ]);
            }

            $balance = $this->vouchers->balance($locked);

            if (bccomp($amount, $balance, MoneyMath::MONEY_SCALE) > 0) {
                throw ValidationException::withMessages([
                    $errorKey => __('admin.vouchers.errors.insufficient_balance', [
                        'available' => $balance,
                        'requested' => $amount,
                    ]),
                ]);
            }

            $saleDue = $this->ledger->saleOutstanding($sale);

            if (bccomp($amount, $saleDue, MoneyMath::MONEY_SCALE) > 0) {
                throw ValidationException::withMessages([
                    $errorKey => __('admin.vouchers.errors.amount_exceeds_due', [
                        'due' => $saleDue,
                        'requested' => $amount,
                    ]),
                ]);
            }

            $payment = Payment::create([
                'sale_id' => $sale->getKey(),
                'customer_id' => $customer->getKey(),
                'type' => PaymentType::SalePayment->value,
                'method' => PaymentMethod::Voucher->value,
                'amount' => $amount,
                'paid_on' => $paidOn,
                'reference' => $locked->code,
            ]);

            $redemption = VoucherRedemption::create([
                'voucher_id' => $locked->getKey(),
                'sale_id' => $sale->getKey(),
                'payment_id' => $payment->getKey(),
                'amount' => $amount,
                'created_by' => auth()->id(),
            ]);

            AuditLogger::log(
                'vouchers.redeemed',
                $locked,
                ['balance' => $balance],
                [
                    'voucher_code' => $locked->code,
                    'sale_id' => $sale->getKey(),
                    'invoice_no' => $sale->invoice_no,
                    'payment_id' => $payment->getKey(),
                    'redemption_id' => $redemption->getKey(),
                    'amount' => $amount,
                    'balance_after' => $this->vouchers->balance($locked),
                ],
            );

            return $payment;
        });
    }
}
