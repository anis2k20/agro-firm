<?php

namespace App\Actions\Vouchers;

use App\Enums\VoucherStatus;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R15: a voucher can be cancelled only while active and never redeemed.
 */
final class CancelVoucher
{
    public function handle(Voucher $voucher): Voucher
    {
        return DB::transaction(function () use ($voucher): Voucher {
            $locked = Voucher::query()
                ->whereKey($voucher->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isActive()) {
                throw ValidationException::withMessages([
                    'voucher' => __('admin.vouchers.errors.already_cancelled'),
                ]);
            }

            if (VoucherRedemption::query()->where('voucher_id', $locked->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'voucher' => __('admin.vouchers.errors.cannot_cancel_redeemed'),
                ]);
            }

            $oldValues = array_intersect_key($locked->getAttributes(), array_flip($locked->getFillable()));
            $locked->status = VoucherStatus::Cancelled;
            $locked->save();

            AuditLogger::log(
                'vouchers.cancelled',
                $locked,
                $oldValues,
                array_intersect_key($locked->getAttributes(), array_flip($locked->getFillable())),
            );

            return $locked;
        });
    }
}
