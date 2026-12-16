<?php

namespace Tests\Feature\M7;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_guest_is_redirected_from_customer_pages(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->get(route('customers.create'))->assertRedirect(route('login'));
    }

    public function test_owner_creates_updates_and_deletes_a_customer_with_audit(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post(route('customers.store'), [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address' => 'Savar, Dhaka',
            'credit_limit' => '5000',
            'notes' => 'Weekly buyer',
            'is_active' => '1',
        ])->assertRedirect(route('customers.index'))->assertSessionHas('status');

        $customer = Customer::query()->firstOrFail();
        $this->assertSame('Rahim Uddin', $customer->name);
        $this->assertSame('01712345678', $customer->phone);
        $this->assertSame('5000.00', $customer->credit_limit);
        $this->assertTrue($customer->is_active);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'customers.created',
            'subject_type' => $customer->getMorphClass(),
            'subject_id' => $customer->id,
            'causer_id' => $owner->id,
        ]);

        $this->actingAs($owner)->put(route('customers.update', $customer), [
            'name' => 'Rahim Uddin Ahmed',
            'phone' => '01712345678',
            'address' => 'Mirpur, Dhaka',
            'credit_limit' => '7500.50',
            'notes' => 'Monthly settlement',
            'is_active' => '0',
        ])->assertRedirect(route('customers.index'));

        $customer->refresh();
        $this->assertSame('Rahim Uddin Ahmed', $customer->name);
        $this->assertSame('7500.50', $customer->credit_limit);
        $this->assertFalse($customer->is_active);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'customers.updated',
            'subject_type' => $customer->getMorphClass(),
            'subject_id' => $customer->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'customers.deleted',
            'subject_type' => $customer->getMorphClass(),
            'subject_id' => $customer->id,
        ]);
    }

    public function test_cashier_can_create_customers_but_cannot_set_a_credit_limit(): void
    {
        $cashier = $this->userWithRole('cashier');

        $this->actingAs($cashier)->post(route('customers.store'), [
            'name' => 'Karim Sheikh',
            'phone' => '01812345678',
            'credit_limit' => '9000',
            'is_active' => '1',
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::query()->firstOrFail();
        $this->assertSame('0.00', $customer->credit_limit);

        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->put(route('customers.update', $customer), [
            'name' => 'Karim Sheikh',
            'phone' => '01812345678',
            'credit_limit' => '3000',
            'is_active' => '1',
        ])->assertRedirect(route('customers.index'));

        $this->assertSame('3000.00', $customer->fresh()->credit_limit);

        // The cashier may still edit the profile, but the credit limit is kept.
        $this->actingAs($cashier)->put(route('customers.update', $customer), [
            'name' => 'Karim Sheikh Jr',
            'phone' => '01812345678',
            'credit_limit' => '99000',
            'is_active' => '1',
        ])->assertRedirect(route('customers.index'));

        $customer->refresh();
        $this->assertSame('Karim Sheikh Jr', $customer->name);
        $this->assertSame('3000.00', $customer->credit_limit);
    }

    public function test_worker_cannot_access_customer_pages(): void
    {
        $worker = $this->userWithRole('worker');

        $this->actingAs($worker)->get(route('customers.index'))->assertForbidden();
        $this->actingAs($worker)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($worker)->post(route('customers.store'), [
            'name' => 'No Access',
        ])->assertForbidden();
    }

    public function test_phone_must_be_unique(): void
    {
        $owner = $this->userWithRole('owner');
        Customer::factory()->create(['phone' => '01711111111']);

        $this->actingAs($owner)->post(route('customers.store'), [
            'name' => 'Duplicate Phone',
            'phone' => '01711111111',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(1, Customer::query()->count());
    }

    public function test_customer_with_sales_cannot_be_deleted(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();

        Sale::create([
            'invoice_no' => 'INV-202612-9001',
            'customer_id' => $customer->id,
            'sold_on' => now()->toDateString(),
            'subtotal' => '100.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '100.00',
            'paid_total' => '100.00',
            'due_amount' => '0.00',
            'status' => 'completed',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->from(route('customers.index'))
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_unknown_customer_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get(route('customers.edit', 999999))->assertNotFound();
        $this->actingAs($owner)->delete(route('customers.destroy', 999999))->assertNotFound();
    }
}
