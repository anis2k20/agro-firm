<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can('customers.view');
    }

    public function create(User $user): bool
    {
        return $user->can('customers.manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage');
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage');
    }

    public function changeCreditLimit(User $user, Customer $customer): bool
    {
        return $user->can('customers.credit_limit');
    }

    public function collectDue(User $user, Customer $customer): bool
    {
        return $user->can('dues.collect');
    }

    public function adjustLedger(User $user, Customer $customer): bool
    {
        return $user->can('ledger.adjust');
    }

    public function managePortalAccount(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage') && $user->hasAnyRole(['owner', 'manager']);
    }
}
