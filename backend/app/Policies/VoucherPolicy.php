<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Voucher;

class VoucherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('vouchers.view');
    }

    public function view(User $user, Voucher $voucher): bool
    {
        return $user->can('vouchers.view');
    }

    public function create(User $user): bool
    {
        return $user->can('vouchers.issue');
    }

    public function cancel(User $user, Voucher $voucher): bool
    {
        return $user->can('vouchers.issue');
    }

    public function redeem(User $user, Voucher $voucher): bool
    {
        return $user->can('vouchers.redeem');
    }
}
