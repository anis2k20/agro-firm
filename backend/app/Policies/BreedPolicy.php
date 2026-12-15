<?php

namespace App\Policies;

use App\Models\Breed;
use App\Models\User;

class BreedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('breeds.view');
    }

    public function view(User $user, Breed $model): bool
    {
        return $user->can('breeds.view');
    }

    public function create(User $user): bool
    {
        return $user->can('breeds.create');
    }

    public function update(User $user, Breed $model): bool
    {
        return $user->can('breeds.update');
    }

    public function delete(User $user, Breed $model): bool
    {
        return $user->can('breeds.delete');
    }
}
