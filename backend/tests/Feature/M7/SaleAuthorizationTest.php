<?php

namespace Tests\Feature\M7;

use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SaleAuthorizationTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_guest_is_redirected_from_sale_pages(): void
    {
        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('sales.create'))->assertRedirect(route('login'));
    }

    public function test_worker_cannot_access_sales(): void
    {
        $worker = $this->userWithRole('worker');

        $this->actingAs($worker)->get(route('sales.index'))->assertForbidden();
        $this->actingAs($worker)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($worker)->post(route('sales.store'), [])->assertForbidden();
    }

    public function test_cashier_can_view_create_and_print_sales(): void
    {
        $cashier = $this->userWithRole('cashier');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $this->lot($egg, $unit, '100', '2026-12-15');

        $this->actingAs($cashier)->get(route('sales.create'))->assertOk();

        $this->actingAs($cashier)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            ['payments' => [$this->salePaymentPayload('cash', '120.00')]],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();

        $this->actingAs($cashier)->get(route('sales.show', $sale))->assertOk();
        $this->actingAs($cashier)->get(route('sales.print', $sale))->assertOk();
    }

    public function test_sale_view_permission_does_not_grant_printing(): void
    {
        $this->seedM1Roles();

        $viewer = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $viewer->givePermissionTo('sales.view');

        $sale = $this->saleWithOneLine();

        $this->actingAs($viewer)->get(route('sales.index'))->assertOk();
        $this->actingAs($viewer)->get(route('sales.show', $sale))->assertOk();
        $this->actingAs($viewer)->get(route('sales.print', $sale))->assertForbidden();
        $this->actingAs($viewer)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('sales.store'), [])->assertForbidden();
    }

    public function test_unknown_sale_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get(route('sales.show', 999999))->assertNotFound();
        $this->actingAs($owner)->get(route('sales.print', 999999))->assertNotFound();
    }

    public function test_customer_credit_limit_is_hidden_from_users_without_the_permission(): void
    {
        $cashier = $this->userWithRole('cashier');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create(['name' => 'Credit Buyer']);

        $response = $this->actingAs($cashier)->get(route('customers.index'))->assertOk();
        $response->assertDontSee('5000.00');

        $this->actingAs($cashier)
            ->get(route('customers.edit', $customer))
            ->assertOk()
            ->assertDontSee('credit_limit');
    }

    private function saleWithOneLine(): Sale
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct();
        $this->lot($egg, $unit, '100', '2026-12-15');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '12.00')],
            ['payments' => [$this->salePaymentPayload('cash', '120.00')]],
        ))->assertRedirect();

        return Sale::query()->firstOrFail();
    }
}
