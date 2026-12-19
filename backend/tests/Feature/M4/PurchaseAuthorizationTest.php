<?php

namespace Tests\Feature\M4;

use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class PurchaseAuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_and_manager_can_manage_purchases_and_view_stock(): void
    {
        $purchase = Purchase::factory()->create();

        foreach (['owner', 'manager'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/purchases')->assertOk();
            $this->actingAs($user)->get('/purchases/create')->assertOk();
            $this->actingAs($user)->get('/purchases/'.$purchase->getKey())->assertOk();
            $this->actingAs($user)->get('/stock')->assertOk();
        }
    }

    public function test_cashier_and_worker_can_view_stock_but_not_purchases(): void
    {
        $purchase = Purchase::factory()->create();

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/stock')->assertOk();
            $this->actingAs($user)->get('/purchases')->assertForbidden();
            $this->actingAs($user)->get('/purchases/create')->assertForbidden();
            $this->actingAs($user)->get('/purchases/'.$purchase->getKey())->assertForbidden();
            $this->actingAs($user)->post('/purchases', [])->assertForbidden();
            $this->actingAs($user)
                ->post('/purchases/'.$purchase->getKey().'/void', ['void_reason' => 'not allowed'])
                ->assertForbidden();
        }
    }

    public function test_cashier_cannot_void_a_purchase(): void
    {
        $cashier = $this->userWithRole('cashier');
        $purchase = Purchase::factory()->create();

        $this->actingAs($cashier)
            ->post('/purchases/'.$purchase->getKey().'/void', ['void_reason' => 'not allowed'])
            ->assertForbidden();

        $this->assertNull($purchase->fresh()->voided_at);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $purchase = Purchase::factory()->create();

        $this->get('/purchases')->assertRedirect(route('login'));
        $this->get('/purchases/create')->assertRedirect(route('login'));
        $this->get('/purchases/'.$purchase->getKey())->assertRedirect(route('login'));
        $this->get('/stock')->assertRedirect(route('login'));
        $this->post('/purchases', [])->assertRedirect(route('login'));
        $this->post('/purchases/'.$purchase->getKey().'/void', [])->assertRedirect(route('login'));
    }

    public function test_missing_purchase_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get('/purchases/999999')->assertNotFound();
    }

    public function test_sidebar_shows_stock_and_purchases_links_by_permission(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('auth.permissions', fn ($permissions): bool => collect($permissions)->contains('stock.view')
                    && collect($permissions)->contains('purchases.view'))
            );

        $this->actingAs($worker)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('auth.permissions', fn ($permissions): bool => collect($permissions)->contains('stock.view')
                    && ! collect($permissions)->contains('purchases.view'))
            );
    }
}
