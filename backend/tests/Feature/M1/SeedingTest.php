<?php

namespace Tests\Feature\M1;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_permissions_settings_and_demo_users_are_seeded(): void
    {
        $this->seed();

        foreach (['owner', 'manager', 'cashier', 'worker'] as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role, 'guard_name' => 'web']);
        }

        $demoCredentials = [
            'owner@example.com' => 'owner',
            'manager@example.com' => 'manager',
            'cashier@example.com' => 'cashier',
            'worker@example.com' => 'worker',
        ];

        foreach ($demoCredentials as $email => $role) {
            $user = User::query()->where('email', $email)->first();

            $this->assertNotNull($user, "Missing demo user {$email}");
            $this->assertTrue($user->hasRole($role));
            $this->assertTrue(Hash::check('password', $user->password));
            $this->assertTrue($user->is_active);
        }

        $this->assertSame('90', Setting::value('voucher_default_days'));
        $this->assertSame('3', Setting::value('vaccine_reminder_days'));
        $this->assertSame('Agro Firm', Setting::value('farm_name'));

        $owner = User::query()->where('email', 'owner@example.com')->firstOrFail();
        $manager = User::query()->where('email', 'manager@example.com')->firstOrFail();
        $cashier = User::query()->where('email', 'cashier@example.com')->firstOrFail();
        $worker = User::query()->where('email', 'worker@example.com')->firstOrFail();

        foreach (['users.view', 'users.create', 'settings.update', 'activity_log.view', 'customers.credit_limit', 'ledger.adjust', 'reports.profit'] as $permission) {
            $this->assertTrue($owner->hasPermissionTo($permission));
        }

        $this->assertFalse($manager->hasPermissionTo('users.view'));
        $this->assertFalse($manager->hasPermissionTo('settings.update'));
        $this->assertFalse($manager->hasPermissionTo('activity_log.view'));
        $this->assertFalse($manager->hasPermissionTo('ledger.adjust'));
        $this->assertTrue($manager->hasPermissionTo('species.create'));
        $this->assertTrue($manager->hasPermissionTo('reports.profit'));
        $this->assertTrue($manager->hasPermissionTo('vouchers.issue'));

        $this->assertTrue($cashier->hasPermissionTo('species.view'));
        $this->assertFalse($cashier->hasPermissionTo('species.create'));
        $this->assertTrue($cashier->hasPermissionTo('sales.create'));
        $this->assertTrue($cashier->hasPermissionTo('vouchers.redeem'));
        $this->assertFalse($cashier->hasPermissionTo('vouchers.issue'));
        $this->assertFalse($cashier->hasPermissionTo('expenses.view'));
        $this->assertFalse($cashier->hasPermissionTo('reports.profit'));

        $this->assertTrue($worker->hasPermissionTo('feedings.manage'));
        $this->assertTrue($worker->hasPermissionTo('livestock_events.death'));
        $this->assertFalse($worker->hasPermissionTo('sales.create'));
        $this->assertFalse($worker->hasPermissionTo('customers.view'));
        $this->assertFalse($worker->hasPermissionTo('species.create'));
        $this->assertFalse($worker->hasPermissionTo('reports.profit'));
    }
}
