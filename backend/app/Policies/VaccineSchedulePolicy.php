<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VaccineSchedule;

class VaccineSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('treatments.view');
    }

    public function view(User $user, VaccineSchedule $model): bool
    {
        return $user->can('treatments.view');
    }

    public function create(User $user): bool
    {
        return $user->can('treatments.manage');
    }

    public function update(User $user, VaccineSchedule $model): bool
    {
        return $user->can('treatments.manage');
    }
}
