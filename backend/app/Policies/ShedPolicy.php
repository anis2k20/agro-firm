<?php

namespace App\Policies;

use App\Models\Shed;
use App\Models\User;

class ShedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sheds.view');
    }

    public function view(User $user, Shed $model): bool
    {
        return $user->can('sheds.view');
    }

    public function create(User $user): bool
    {
        return $user->can('sheds.create');
    }

    public function update(User $user, Shed $model): bool
    {
        return $user->can('sheds.update');
    }

    public function delete(User $user, Shed $model): bool
    {
        return $user->can('sheds.delete');
    }
}
