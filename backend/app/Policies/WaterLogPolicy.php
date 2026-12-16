<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WaterLog;

class WaterLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('water_logs.view');
    }

    public function view(User $user, WaterLog $model): bool
    {
        return $user->can('water_logs.view');
    }

    public function create(User $user): bool
    {
        return $user->can('water_logs.manage');
    }
}
