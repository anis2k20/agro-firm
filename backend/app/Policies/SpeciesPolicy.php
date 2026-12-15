<?php

namespace App\Policies;

use App\Models\Species;
use App\Models\User;

class SpeciesPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('species.view');
    }

    public function view(User $user, Species $model): bool
    {
        return $user->can('species.view');
    }

    public function create(User $user): bool
    {
        return $user->can('species.create');
    }

    public function update(User $user, Species $model): bool
    {
        return $user->can('species.update');
    }

    public function delete(User $user, Species $model): bool
    {
        return $user->can('species.delete');
    }
}
