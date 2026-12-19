<?php

namespace Tests\Feature\Inertia;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class InertiaFoundationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_login_page_renders_the_auth_login_component(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('auth.user', null)
                ->where('auth.permissions', [])
                ->has('locale')
                ->has('appName')
                ->has('labels.email')
                ->has('labels.password')
                ->has('labels.submit')
                ->missing('auth.user.email'));
    }

    public function test_guest_is_redirected_from_admin_routes(): void
    {
        foreach (['/dashboard', '/users', '/settings', '/activity-log'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_wrong_role_user_receives_forbidden_on_an_admin_route(): void
    {
        $worker = $this->userWithRole('worker');

        $this->actingAs($worker)
            ->get('/users')
            ->assertForbidden();
    }
}
