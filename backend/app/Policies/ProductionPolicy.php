<?php

namespace App\Policies;

use App\Models\Production;
use App\Models\User;

class ProductionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('productions.view');
    }

    public function view(User $user, Production $model): bool
    {
        return $user->can('productions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('productions.manage');
    }

    public function void(User $user, Production $model): bool
    {
        return $user->can('rows.void');
    }
}
