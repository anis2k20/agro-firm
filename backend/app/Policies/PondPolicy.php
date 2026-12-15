<?php

namespace App\Policies;

use App\Models\Pond;
use App\Models\User;

class PondPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ponds.view');
    }

    public function view(User $user, Pond $model): bool
    {
        return $user->can('ponds.view');
    }

    public function create(User $user): bool
    {
        return $user->can('ponds.create');
    }

    public function update(User $user, Pond $model): bool
    {
        return $user->can('ponds.update');
    }

    public function delete(User $user, Pond $model): bool
    {
        return $user->can('ponds.delete');
    }
}
