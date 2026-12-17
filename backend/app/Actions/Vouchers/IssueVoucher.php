<?php

namespace App\Actions\Vouchers;

use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\Voucher;
use App\Services\Accounting\VoucherService;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R15: issuing a voucher is a liability. No income/expense and no customer
 * ledger entry is created.
 */
final class IssueVoucher
{
    public function __construct(private readonly VoucherService $vouchers) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Voucher
    {
        return DB::transaction(function () use ($data): Voucher {
            $customer = Customer::query()
                ->whereKey((int) $data['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => __('admin.sales.errors.inactive_customer'),
                ]);
            }

            $expiresOn = isset($data['expires_on']) && $data['expires_on'] !== ''
                ? (string) $data['expires_on']
                : null;

            $voucher = $this->vouchers->issue(
                $customer,
                (string) $data['amount'],
                (string) $data['issued_on'],
                VoucherSource::Manual,
                null,
                isset($data['notes']) ? (string) $data['notes'] : null,
                $expiresOn,
            );

            AuditLogger::log(
                'vouchers.issued',
                $voucher,
                [],
                array_intersect_key($voucher->getAttributes(), array_flip($voucher->getFillable())),
            );

            return $voucher;
        });
    }
}
