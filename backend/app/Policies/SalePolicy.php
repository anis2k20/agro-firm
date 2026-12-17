<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sales.view');
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->can('sales.view');
    }

    public function create(User $user): bool
    {
        return $user->can('sales.create');
    }

    public function print(User $user, Sale $sale): bool
    {
        return $user->can('sales.print');
    }

    public function cancel(User $user, Sale $sale): bool
    {
        return $user->can('sales.cancel');
    }

    public function createReturn(User $user, Sale $sale): bool
    {
        return $user->can('returns.create');
    }
}
