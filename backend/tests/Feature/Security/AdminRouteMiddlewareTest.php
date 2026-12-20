<?php

namespace Tests\Feature\Security;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class AdminRouteMiddlewareTest extends TestCase
{
    /**
     * Public web routes are limited to the root redirect and guest login.
     *
     * @var list<string>
     */
    private const PUBLIC_ROUTES = [
        'login',
        'login.store',
    ];

    /**
     * Authenticated routes that intentionally have no module permission
     * middleware because the check happens in the action/controller.
     *
     * - dashboard/logout/locale: shared authenticated shell actions.
     * - reports.export: permission depends on the exported report type and is
     *   enforced by ReportController::export().
     * - customers.portal-account.*: enforced by CustomerPolicy and the
     *   managePortalAccount gate in CustomerPortalAccountController.
     * - livestock-units.events.store: event-type permissions are enforced by
     *   StoreUnitEventRequest::authorize().
     *
     * @var list<string>
     */
    private const AUTH_ONLY_OR_ACTION_SCOPED_ROUTES = [
        'dashboard',
        'logout',
        'locale.update',
        'reports.export',
        'customers.portal-account.store',
        'customers.portal-account.reset',
        'livestock-units.events.store',
    ];

    public function test_every_protected_admin_route_has_auth_and_active_middleware(): void
    {
        $protected = $this->protectedWebRoutes();

        $this->assertNotEmpty($protected);

        foreach ($protected as $name => $route) {
            $middleware = $route->middleware();

            $this->assertContains(
                'auth',
                $middleware,
                "Admin route [{$name}] ({$route->uri()}) is missing the auth middleware.",
            );
            $this->assertContains(
                'active',
                $middleware,
                "Admin route [{$name}] ({$route->uri()}) is missing the active middleware.",
            );
        }
    }

    public function test_every_module_route_has_permission_or_role_middleware(): void
    {
        foreach ($this->protectedWebRoutes() as $name => $route) {
            if (in_array($name, self::AUTH_ONLY_OR_ACTION_SCOPED_ROUTES, true)) {
                continue;
            }

            $middleware = $route->middleware();
            $hasAuthorization = collect($middleware)->contains(
                fn (string $item): bool => str_starts_with($item, 'permission:')
                    || str_starts_with($item, 'role:')
                    || str_starts_with($item, 'role_or_permission:'),
            );

            $this->assertTrue(
                $hasAuthorization,
                "Module route [{$name}] ({$route->uri()}) has neither permission nor role middleware.",
            );
        }
    }

    public function test_public_web_routes_are_limited_to_the_root_redirect_and_guest_login(): void
    {
        $public = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! in_array('web', $route->middleware(), true)) {
                continue;
            }

            $uri = $route->uri();
            $name = $route->getName();

            if ($uri === '' || $name === null) {
                continue;
            }

            if (str_starts_with($uri, 'sanctum/') || str_starts_with($uri, '_inertia/')) {
                continue;
            }

            if (in_array($name, self::PUBLIC_ROUTES, true)) {
                $public[$name] = $route->methods();
                $this->assertContains('guest', $route->middleware(), "Public route [{$name}] must use the guest middleware.");

                continue;
            }

            $this->assertContains('auth', $route->middleware(), "Web route [{$name}] is not protected by auth.");
        }

        ksort($public);
        $this->assertSame(['login', 'login.store'], array_keys($public));
        $this->assertContains('GET', $public['login']);
        $this->assertContains('POST', $public['login.store']);
    }

    public function test_action_scoped_routes_keep_explicit_server_side_authorization(): void
    {
        $reportController = (string) file_get_contents(app_path('Http/Controllers/Admin/ReportController.php'));
        $this->assertStringContainsString('$this->ensureCan($request, $permission);', $reportController);

        $portalAccountController = (string) file_get_contents(app_path('Http/Controllers/Admin/CustomerPortalAccountController.php'));
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($portalAccountController, "\$this->authorize('managePortalAccount', \$customer);"),
        );

        $storeUnitEventRequest = (string) file_get_contents(app_path('Http/Requests/Admin/StoreUnitEventRequest.php'));
        $this->assertStringContainsString('livestock_events.death', $storeUnitEventRequest);
        $this->assertStringContainsString('livestock_events.weight', $storeUnitEventRequest);
        $this->assertStringContainsString('livestock_units.manage', $storeUnitEventRequest);
    }

    public function test_no_admin_route_bypasses_middleware_through_without_middleware(): void
    {
        $webRoutes = [];

        foreach (RouteFacade::getRoutes() as $route) {
            $uri = $route->uri();

            if (str_starts_with($uri, 'api/') || str_starts_with($uri, 'sanctum/') || str_starts_with($uri, '_inertia/')) {
                continue;
            }

            if (in_array('web', $route->middleware(), true) || in_array('auth', $route->middleware(), true)) {
                $webRoutes[] = $route;
            }
        }

        $this->assertNotEmpty($webRoutes);

        foreach ($webRoutes as $route) {
            $this->assertNotContains('auth', $route->excludedMiddleware(), 'Route ['.$route->uri().'] excludes auth middleware.');
        }
    }

    /**
     * @return array<string, Route>
     */
    private function protectedWebRoutes(): array
    {
        $protected = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! in_array('web', $route->middleware(), true)) {
                continue;
            }

            $uri = $route->uri();
            $name = $route->getName();

            if ($uri === '' || $name === null) {
                continue;
            }

            if (str_starts_with($uri, 'api/')
                || str_starts_with($uri, 'sanctum/')
                || str_starts_with($uri, '_inertia/')
                || $uri === 'up') {
                continue;
            }

            if (in_array($name, self::PUBLIC_ROUTES, true)) {
                continue;
            }

            $protected[$name] = $route;
        }

        return $protected;
    }
}
