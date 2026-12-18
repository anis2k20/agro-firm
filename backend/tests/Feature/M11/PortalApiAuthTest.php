<?php

namespace Tests\Feature\M11;

use App\Models\Customer;
use App\Models\CustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\BuildsPortalData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class PortalApiAuthTest extends TestCase
{
    use BuildsPortalData, CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_protected_endpoints_require_a_token_with_401_json_contract(): void
    {
        $endpoints = [
            ['GET', '/api/v1/me'],
            ['GET', '/api/v1/purchases'],
            ['GET', '/api/v1/purchases/1'],
            ['GET', '/api/v1/purchases/1/receipt'],
            ['GET', '/api/v1/payments'],
            ['GET', '/api/v1/vouchers'],
            ['GET', '/api/v1/stock'],
            ['POST', '/api/v1/logout'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);

            $response->assertUnauthorized()
                ->assertExactJsonStructure(['success', 'message'])
                ->assertJson([
                    'success' => false,
                    'message' => __('api.unauthenticated'),
                ]);
        }
    }

    public function test_admin_token_is_rejected_even_with_portal_ability(): void
    {
        $owner = $this->userWithRole('owner');
        $plain = 'admin-portal-token';
        $tokenModel = new PersonalAccessToken;
        $tokenModel->forceFill([
            'tokenable_type' => $owner->getMorphClass(),
            'tokenable_id' => $owner->getKey(),
            'name' => 'admin',
            'token' => hash('sha256', $plain),
            'abilities' => json_encode(['portal']),
        ])->save();
        $adminToken = $tokenModel->getKey().'|'.$plain;

        $this->withToken($adminToken)->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertExactJsonStructure(['success', 'message'])
            ->assertJsonPath('success', false);
    }

    public function test_customer_token_without_portal_ability_is_rejected(): void
    {
        $customer = $this->createPortalCustomer();
        $account = $this->createPortalAccount($customer);
        $token = $this->portalToken($account, ['other']);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_inactive_account_or_customer_is_rejected_on_login_and_existing_token(): void
    {
        $customer = $this->createPortalCustomer(['phone' => '01710000001']);
        $account = $this->createPortalAccount($customer, ['phone' => '01710000001']);
        $token = $this->portalToken($account);

        $account->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/login', [
            'phone' => '01710000001',
            'password' => 'secret123',
        ])->assertStatus(422)->assertJsonPath('success', false);

        $account->update(['is_active' => true]);
        $customer->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/login', [
            'phone' => '01710000001',
            'password' => 'secret123',
        ])->assertStatus(422);
    }

    public function test_login_returns_customer_and_portal_token_and_updates_last_login(): void
    {
        $customer = $this->createPortalCustomer([
            'name' => 'Rahim Uddin',
            'phone' => '01710000002',
        ]);
        $account = $this->createPortalAccount($customer, [
            'phone' => '01710000002',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'phone' => '01710000002',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertExactJsonStructure([
                'success',
                'message',
                'data' => [
                    'customer' => ['name', 'phone'],
                    'token',
                ],
            ])
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.name', 'Rahim Uddin')
            ->assertJsonPath('data.customer.phone', '01710000002');

        $payload = $response->json();
        $this->assertNoForbiddenKeys($payload);
        $this->assertNotEmpty($payload['data']['token']);
        $this->assertNotNull($account->fresh()->last_login_at);

        $plainToken = explode('|', (string) $payload['data']['token'], 2)[1] ?? '';
        $token = PersonalAccessToken::findToken($plainToken);
        $this->assertNotNull($token);
        $this->assertSame(CustomerAccount::class, $token->tokenable_type);
        $this->assertTrue($token->can('portal'));
    }

    public function test_login_validation_and_invalid_credentials_return_422(): void
    {
        $customer = $this->createPortalCustomer(['phone' => '01710000003']);
        $this->createPortalAccount($customer, ['phone' => '01710000003', 'password' => 'secret123']);

        $this->postJson('/api/v1/login', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['phone', 'password']]);

        $this->postJson('/api/v1/login', [
            'phone' => '01710000003',
            'password' => 'wrong-password',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.phone.0', __('api.invalid_credentials'));

        $this->postJson('/api/v1/login', [
            'phone' => '01799999999',
            'password' => 'secret123',
        ])->assertStatus(422)
            ->assertJsonPath('errors.phone.0', __('api.invalid_credentials'));
    }

    public function test_login_is_throttled_to_five_requests_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'phone' => '01710000004',
                'password' => 'wrong',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/login', [
            'phone' => '01710000004',
            'password' => 'wrong',
        ])->assertStatus(429)
            ->assertExactJsonStructure(['success', 'message'])
            ->assertJsonPath('message', __('api.too_many_requests'));
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $customer = $this->createPortalCustomer();
        $account = $this->createPortalAccount($customer);
        $token = $this->portalToken($account);

        $this->assertSame(1, $account->tokens()->count());

        $this->withToken($token)->postJson('/api/v1/logout')
            ->assertOk()
            ->assertExactJsonStructure(['success', 'message', 'data'])
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', null)
            ->assertJsonPath('message', __('api.logged_out'));

        $this->assertSame(0, $account->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_portal_endpoints_are_throttled_to_sixty_requests_per_minute(): void
    {
        $customer = $this->createPortalCustomer();
        $account = $this->createPortalAccount($customer);
        $token = $this->portalToken($account);

        for ($i = 0; $i < 60; $i++) {
            $this->withToken($token)->getJson('/api/v1/stock')->assertOk();
        }

        $this->withToken($token)->getJson('/api/v1/stock')
            ->assertStatus(429)
            ->assertExactJsonStructure(['success', 'message'])
            ->assertJsonPath('message', __('api.too_many_requests'));
    }
}
