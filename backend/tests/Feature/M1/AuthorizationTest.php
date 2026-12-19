<?php

namespace Tests\Feature\M1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_can_access_all_m1_admin_pages(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get('/dashboard')->assertOk();
        $this->actingAs($owner)->get('/users')->assertOk();
        $this->actingAs($owner)->get('/users/create')->assertOk();
        $this->actingAs($owner)->get('/settings')->assertOk();
        $this->actingAs($owner)->get('/activity-log')->assertOk();
    }

    public function test_non_owner_roles_cannot_access_owner_only_pages(): void
    {
        foreach (['manager', 'cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            foreach (['/users', '/users/create', '/settings', '/activity-log'] as $path) {
                $this->actingAs($user)->get($path)->assertForbidden();
            }

            $this->actingAs($user)->get('/dashboard')->assertOk();
        }
    }

    public function test_owner_and_manager_can_access_future_modules_via_permissions(): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');
        $cashier = $this->userWithRole('cashier');
        $worker = $this->userWithRole('worker');

        $this->assertTrue($owner->can('species.create'));
        $this->assertTrue($manager->can('species.create'));
        $this->assertFalse($cashier->can('species.create'));
        $this->assertFalse($worker->can('species.create'));

        $this->assertTrue($manager->can('expenses.manage'));
        $this->assertFalse($cashier->can('expenses.manage'));
        $this->assertFalse($worker->can('expenses.manage'));

        $this->assertTrue($cashier->can('sales.create'));
        $this->assertFalse($worker->can('sales.create'));

        $this->assertTrue($worker->can('feedings.manage'));
        $this->assertFalse($cashier->can('feedings.manage'));

        $this->assertTrue($owner->can('settings.update'));
        $this->assertFalse($manager->can('settings.update'));
    }

    public function test_sidebar_navigation_is_filtered_by_permission(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');

        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('moduleLinks', fn ($links): bool => collect($links)->pluck('href')->contains(route('users.index'))
                    && collect($links)->pluck('href')->contains(route('settings.edit'))
                    && collect($links)->pluck('href')->contains(route('activity-log.index')))
            );

        $this->actingAs($worker)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('moduleLinks', fn ($links): bool => ! collect($links)->pluck('href')->contains(route('users.index'))
                    && ! collect($links)->pluck('href')->contains(route('settings.edit'))
                    && ! collect($links)->pluck('href')->contains(route('activity-log.index')))
            );
    }

    public function test_unauthenticated_post_routes_require_authentication(): void
    {
        $this->post('/users', [])->assertRedirect(route('login'));
        $this->put('/settings', [])->assertRedirect(route('login'));
        $this->post('/locale', ['locale' => 'en'])->assertRedirect(route('login'));
    }
}
