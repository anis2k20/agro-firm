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

        $sharedKeys = array_keys($shared);
        sort($sharedKeys);
        $this->assertSame(['appName', 'auth', 'errors', 'flash', 'locale'], $sharedKeys);
        $this->assertSame(['user', 'permissions'], array_keys($shared['auth']));
        $this->assertSame(['success', 'error'], array_keys($shared['flash']));
        $this->assertSame(
            ['id' => $owner->id, 'name' => 'Owner One', 'role' => 'owner'],
            $shared['auth']['user'],
        );
        $this->assertSame(['id', 'name', 'role'], array_keys($shared['auth']['user']));
        $this->assertNotSame([], $permissions);
        $this->assertTrue(collect($permissions)
            ->every(fn ($permission): bool => is_string($permission)));
        $this->assertArrayHasKey('locale', $shared);
        $this->assertNotNull($appName);
        $this->assertArrayNotHasKey('settings', $shared);
        $this->assertArrayNotHasKey('users', $shared);
        $this->assertArrayNotHasKey('email', $shared['auth']['user']);
        $this->assertArrayNotHasKey('password', $shared['auth']['user']);
        $this->assertArrayNotHasKey('remember_token', $shared['auth']['user']);
        $this->assertArrayNotHasKey('two_factor_secret', $shared['auth']['user']);
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $shared['auth']['user']);
    }

    public function test_no_ziggy_or_global_route_dump_is_shipped(): void
    {
        $root = base_path();

        $this->assertStringNotContainsString('tightenco/ziggy', (string) file_get_contents($root.'/composer.json'));
        $this->assertStringNotContainsString('tightenco/ziggy', (string) file_get_contents($root.'/composer.lock'));
        $this->assertStringNotContainsString('ziggy', strtolower((string) file_get_contents($root.'/package.json')));

        $views = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($views as $file) {
            if (! $file instanceof \SplFileInfo || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            $this->assertStringNotContainsString('@routes', $contents, $file->getFilename().' must not dump all routes.');
            $this->assertStringNotContainsString('Ziggy', $contents, $file->getFilename().' must not reference Ziggy.');
            $this->assertStringNotContainsString('window.route', $contents, $file->getFilename().' must not expose a global route helper.');
        }

        $this->assertStringNotContainsString('@routes', (string) file_get_contents(resource_path('views/app.blade.php')));
    }
}
