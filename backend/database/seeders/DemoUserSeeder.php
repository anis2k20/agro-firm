<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            'owner' => ['name' => 'Owner', 'email' => 'owner@example.com'],
            'manager' => ['name' => 'Manager', 'email' => 'manager@example.com'],
            'cashier' => ['name' => 'Cashier', 'email' => 'cashier@example.com'],
            'worker' => ['name' => 'Worker', 'email' => 'worker@example.com'],
        ];

        foreach ($users as $role => $attributes) {
            $user = User::query()->updateOrCreate(
                ['email' => $attributes['email']],
                [
                    'name' => $attributes['name'],
                    'password' => 'password',
                    'locale' => 'en',
                    'is_active' => true,
                ],
            );

            $user->syncRoles([$role]);
        }
    }
}
