<?php

namespace Tests\Support;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

trait CreatesM1Users
{
    protected function seedM1Roles(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(string $role, array $attributes = []): User
    {
        $this->seedM1Roles();

        $user = User::factory()->create(array_merge([
            'locale' => 'en',
            'is_active' => true,
        ], $attributes));

        $user->assignRole($role);

        return $user;
    }
}
