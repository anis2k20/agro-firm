<?php

namespace Tests\Feature\M1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_login_page_loads_and_guests_are_redirected_to_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

        $this->get('/')->assertRedirect(route('login'));

        foreach (['/dashboard', '/users', '/settings', '/activity-log'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $user = $this->userWithRole('owner', [
            'email' => 'login-owner@example.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'login-owner@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $this->userWithRole('worker', [
            'email' => 'inactive@example.com',
            'password' => 'password',
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => __('admin.auth.inactive')]);
        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->userWithRole('owner');
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $this->userWithRole('owner', [
            'email' => 'rate@example.com',
            'password' => 'password',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'rate@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->from('/login')->post('/login', [
            'email' => 'rate@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
