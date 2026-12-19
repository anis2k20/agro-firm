<?php

namespace Tests\Feature\Inertia;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_shared_props_only_expose_the_allowlisted_keys(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('auth.user', null)
                ->where('auth.permissions', [])
                ->where('flash', ['success' => null, 'error' => null])
                ->has('locale')
                ->has('appName')
                ->missing('auth.user.email')
                ->missing('settings')
                ->missing('farm_name')
                ->missing('permissions')
            );
    }

    public function test_authenticated_shared_props_expose_only_user_identity_and_permission_names(): void
    {
        $owner = $this->userWithRole('owner', [
            'name' => 'Owner One',
            'email' => 'owner-one@example.com',
        ]);

        $this->actingAs($owner);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(fn () => $owner);
        $request->setLaravelSession(app('session.store'));

        $shared = app(HandleInertiaRequests::class)->share($request);
        $permissions = $shared['auth']['permissions'];
        $permissions = $permissions instanceof \Closure ? $permissions() : $permissions;
        $appName = $shared['appName'];
        $appName = $appName instanceof \Closure ? $appName() : $appName;

        $this->assertSame(
            ['id' => $owner->id, 'name' => 'Owner One', 'role' => 'owner'],
            $shared['auth']['user'],
        );
        $this->assertNotSame([], $permissions);
        $this->assertTrue(collect($permissions)
            ->every(fn ($permission): bool => is_string($permission)));
        $this->assertSame(['success', 'error'], array_keys($shared['flash']));
        $this->assertArrayHasKey('locale', $shared);
        $this->assertNotNull($appName);
        $this->assertArrayNotHasKey('settings', $shared);
        $this->assertArrayNotHasKey('users', $shared);
        $this->assertArrayNotHasKey('email', $shared['auth']['user']);
        $this->assertArrayNotHasKey('password', $shared['auth']['user']);
        $this->assertArrayNotHasKey('remember_token', $shared['auth']['user']);
    }
}
