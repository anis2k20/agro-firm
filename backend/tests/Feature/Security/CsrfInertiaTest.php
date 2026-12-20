<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CsrfInertiaTest extends TestCase
{
    public function test_web_middleware_group_keeps_request_forgery_protection(): void
    {
        $web = app('router')->getMiddlewareGroups()['web'] ?? [];

        $this->assertTrue(
            in_array(PreventRequestForgery::class, $web, true)
                || in_array(ValidateCsrfToken::class, $web, true),
            'The web middleware group must keep CSRF protection enabled.',
        );

        $bootstrap = (string) file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringNotContainsString('validateCsrfTokens', $bootstrap);
        $this->assertStringNotContainsString('preventRequestForgery', $bootstrap);
        $this->assertStringNotContainsString('VerifyCsrfToken', $bootstrap);
        $this->assertStringNotContainsString('->except(', $bootstrap);
    }

    public function test_state_changing_admin_routes_are_not_get_routes(): void
    {
        $stateChangingNames = [
            'login.store',
            'logout',
            'locale.update',
            'users.store',
            'users.update',
            'users.destroy',
            'settings.update',
            'customers.store',
            'customers.update',
            'customers.destroy',
            'customers.collect-due',
            'customers.ledger-adjustments.store',
            'customers.portal-account.store',
            'customers.portal-account.reset',
            'sales.store',
            'sales.cancel',
            'sales.returns.store',
            'purchases.store',
            'purchases.void',
            'vouchers.store',
            'vouchers.cancel',
            'feedings.store',
            'feedings.void',
            'treatments.store',
            'treatments.void',
            'vaccine-schedules.store',
            'vaccine-schedules.status',
            'expenses.store',
            'expenses.void',
            'water-logs.store',
            'productions.store',
            'productions.void',
            'livestock-units.store',
            'livestock-units.events.store',
            'livestock-units.events.void',
            'livestock-units.close',
        ];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();

            if ($name === null || ! in_array($name, $stateChangingNames, true)) {
                continue;
            }

            $this->assertNotContains('GET', $route->methods(), "State-changing route [{$name}] must not accept GET.");
            $this->assertNotContains('HEAD', $route->methods(), "State-changing route [{$name}] must not accept HEAD.");
        }

        $namedRoutes = [];

        foreach (Route::getRoutes() as $route) {
            if ($route->getName() !== null) {
                $namedRoutes[] = $route->getName();
            }
        }

        foreach ($stateChangingNames as $name) {
            $this->assertContains($name, $namedRoutes, "Expected named route [{$name}] is missing.");
        }
    }

    public function test_inertia_login_page_sets_xsrf_cookie_and_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertCookie('XSRF-TOKEN');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_session_cookie_defaults_are_http_only_and_same_site_lax(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }
}
