<?php

namespace Tests\Feature\M11;

use App\Models\Customer;
use App\Models\CustomerAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BuildsPortalData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class PortalAccountAdminTest extends TestCase
{
    use BuildsPortalData, CreatesM1Users, RefreshDatabase;

    public function test_guest_is_redirected_from_portal_account_actions(): void
    {
        $customer = Customer::factory()->create();

        $this->post(route('customers.portal-account.store', $customer), [
            'phone' => '01712345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('login'));

        $this->post(route('customers.portal-account.reset', $customer), [
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('login'));
    }

    public function test_owner_creates_a_portal_account_with_audit_log(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create([
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
        ]);

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee(__('admin.customers.portal.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('portal.account', null)
                ->where('can.manage_portal_account', true)
                ->where('urls.portal_store', route('customers.portal-account.store', $customer)));

        $this->actingAs($owner)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01712345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('status');

        $account = CustomerAccount::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('01712345678', $account->phone);
        $this->assertTrue($account->is_active);
        $this->assertTrue(Hash::check('secret123', $account->password));

        $this->assertDatabaseHas('activity_log', [
            'event' => 'portal_accounts.created',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
            'causer_id' => $owner->id,
        ]);

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee(__('admin.customers.portal.reset'))
            ->assertSee('01712345678')
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.account.phone', '01712345678')
                ->where('portal.account.is_active', true)
                ->where('urls.portal_reset', route('customers.portal-account.reset', $customer))
                ->missing('portal.account.password')
                ->missing('portal.account.remember_token'));
    }

    public function test_manager_can_create_and_reset_but_cashier_and_worker_cannot(): void
    {
        $manager = $this->userWithRole('manager');
        $cashier = $this->userWithRole('cashier');
        $worker = $this->userWithRole('worker');
        $customer = Customer::factory()->create(['phone' => '01722222222']);

        $this->actingAs($cashier)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01722222222',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertForbidden();

        $this->actingAs($worker)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01722222222',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertForbidden();

        $this->assertSame(0, CustomerAccount::query()->count());

        $this->actingAs($manager)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01722222222',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('customers.show', $customer));

        $account = CustomerAccount::query()->where('customer_id', $customer->id)->firstOrFail();

        $this->actingAs($cashier)->post(route('customers.portal-account.reset', $customer), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertForbidden();

        $this->actingAs($worker)->post(route('customers.portal-account.reset', $customer), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('customers.portal-account.reset', $customer), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertTrue(Hash::check('newsecret123', $account->fresh()->password));
    }

    public function test_reset_changes_password_revokes_tokens_and_audits(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create(['phone' => '01733333333']);
        $account = $this->createPortalAccount($customer, ['phone' => '01733333333', 'password' => 'secret123']);
        $this->portalToken($account);
        $this->assertSame(1, $account->tokens()->count());

        $this->actingAs($owner)->post(route('customers.portal-account.reset', $customer), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('status');

        $account->refresh();
        $this->assertSame(0, $account->tokens()->count());
        $this->assertFalse(Hash::check('secret123', $account->password));
        $this->assertTrue(Hash::check('newsecret123', $account->password));

        $this->assertDatabaseHas('activity_log', [
            'event' => 'portal_accounts.password_reset',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
            'causer_id' => $owner->id,
        ]);
    }

    public function test_create_validates_phone_password_and_existing_account(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create(['phone' => '01744444444']);
        $other = Customer::factory()->create(['phone' => '01755555555']);

        $this->actingAs($owner)->post(route('customers.portal-account.store', $customer), [
            'phone' => '',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['phone', 'password']);

        $this->createPortalAccount($other, ['phone' => '01755555555']);

        $this->actingAs($owner)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01755555555',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('phone');

        $this->actingAs($owner)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01744444444',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01744444445',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('account');

        $this->assertSame(2, CustomerAccount::query()->count());
    }

    public function test_reset_requires_existing_account_and_unknown_customer_is_404(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();

        $this->actingAs($owner)->post(route('customers.portal-account.reset', $customer), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertNotFound();

        $this->actingAs($owner)->post(route('customers.portal-account.reset', 999999), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertNotFound();
    }
}
