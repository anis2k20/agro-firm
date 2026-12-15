<?php

namespace App\Policies;

use App\Models\LivestockUnit;
use App\Models\User;

class LivestockUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('livestock_units.view');
    }

    public function view(User $user, LivestockUnit $model): bool
    {
        return $user->can('livestock_units.view');
    }

    public function create(User $user): bool
    {
        return $user->can('livestock_units.manage');
    }

    public function update(User $user, LivestockUnit $model): bool
    {
        return $user->can('livestock_units.manage');
    }

    public function delete(User $user, LivestockUnit $model): bool
    {
        return false;
    }
}
