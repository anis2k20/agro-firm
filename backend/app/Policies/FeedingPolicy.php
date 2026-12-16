<?php

namespace App\Policies;

use App\Models\Feeding;
use App\Models\User;

class FeedingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('feedings.view');
    }

    public function view(User $user, Feeding $model): bool
    {
        return $user->can('feedings.view');
    }

    public function create(User $user): bool
    {
        return $user->can('feedings.manage');
    }

    public function void(User $user, Feeding $model): bool
    {
        return $user->can('rows.void');
    }
}
