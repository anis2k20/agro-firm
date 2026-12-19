<?php

namespace Tests\Feature\M1;

use App\Models\Activity;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class UserSettingsActivityTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_can_create_update_and_delete_users_with_audit_log(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);

        $this->get('/users/create')->assertOk();

        $this->post('/users', [
            'name' => 'New Cashier',
            'email' => 'new-cashier@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'cashier',
            'locale' => 'bn',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $cashier = User::query()->where('email', 'new-cashier@example.com')->firstOrFail();
        $this->assertTrue($cashier->hasRole('cashier'));
        $this->assertSame('bn', $cashier->locale);
        $this->assertTrue(Hash::check('secret123', $cashier->password));

        $createdLog = Activity::query()->where('event', 'user.created')->latest('id')->firstOrFail();
        $this->assertSame($owner->id, $createdLog->causer_id);
        $this->assertSame(User::class, $createdLog->subject_type);
        $this->assertSame($cashier->id, $createdLog->subject_id);
        $this->assertContains('cashier', $createdLog->new_values['roles']);
        $this->assertArrayNotHasKey('password', $createdLog->new_values);

        $this->get("/users/{$cashier->id}/edit")->assertOk();

        $this->put("/users/{$cashier->id}", [
            'name' => 'Updated Manager',
            'email' => 'updated-manager@example.com',
            'password' => '',
            'password_confirmation' => '',
            'role' => 'manager',
            'locale' => 'en',
            'is_active' => '0',
        ])->assertRedirect(route('users.index'));

        $cashier->refresh();
        $this->assertSame('Updated Manager', $cashier->name);
        $this->assertSame('updated-manager@example.com', $cashier->email);
        $this->assertFalse($cashier->is_active);
        $this->assertTrue($cashier->hasRole('manager'));
        $this->assertFalse($cashier->hasRole('cashier'));
        $this->assertTrue(Hash::check('secret123', $cashier->password));

        $updatedLog = Activity::query()->where('event', 'user.updated')->latest('id')->firstOrFail();
        $this->assertSame(['cashier'], $updatedLog->old_values['roles']);
        $this->assertSame(['manager'], $updatedLog->new_values['roles']);

        $this->delete("/users/{$cashier->id}")->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $cashier->id]);
        $this->assertDatabaseHas('activity_log', ['event' => 'user.deleted', 'subject_id' => $cashier->id]);
    }

    public function test_user_validation_and_self_protection(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);

        $this->postJson('/users', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'role' => 'unknown-role',
            'locale' => 'fr',
            'is_active' => 'maybe',
        ])->assertStatus(422)->assertJsonValidationErrors([
            'name',
            'email',
            'password',
            'role',
            'locale',
            'is_active',
        ]);

        $this->from("/users/{$owner->id}/edit")->put("/users/{$owner->id}", [
            'name' => $owner->name,
            'email' => $owner->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'owner',
            'locale' => 'en',
            'is_active' => '0',
        ])->assertSessionHasErrors('is_active');

        $this->from("/users/{$owner->id}/edit")->put("/users/{$owner->id}", [
            'name' => $owner->name,
            'email' => $owner->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'manager',
            'locale' => 'en',
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($owner->fresh()->hasRole('owner'));

        $this->delete("/users/{$owner->id}")->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_non_owner_cannot_mutate_users_or_settings(): void
    {
        $cashier = $this->userWithRole('cashier');
        $owner = $this->userWithRole('owner');

        $this->actingAs($cashier)->post('/users', [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'worker',
            'locale' => 'en',
            'is_active' => '1',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.com']);

        $this->actingAs($cashier)->put('/settings', [
            'farm_name' => 'Hacked Farm',
            'voucher_default_days' => 90,
            'vaccine_reminder_days' => 3,
        ])->assertForbidden();

        $this->actingAs($cashier)->put("/users/{$owner->id}", [
            'name' => 'Hacked',
            'email' => $owner->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'owner',
            'locale' => 'en',
            'is_active' => '1',
        ])->assertForbidden();

        $this->assertNotSame('Hacked', $owner->fresh()->name);
        $this->assertNotSame('Hacked Farm', Setting::value('farm_name'));
    }

    public function test_settings_can_be_viewed_and_updated_with_audit_log(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);

        $this->get('/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Edit')
                ->where('values.farm_name', 'Agro Firm')
            );

        $this->put('/settings', [
            'farm_name' => 'Green Valley Farm',
            'address' => 'Savar, Dhaka',
            'phone' => '01700000000',
            'receipt_footer' => 'Thank you',
            'voucher_default_days' => 120,
            'vaccine_reminder_days' => 5,
        ])->assertRedirect(route('settings.edit'));

        $this->assertSame('Green Valley Farm', Setting::value('farm_name'));
        $this->assertSame('Savar, Dhaka', Setting::value('address'));
        $this->assertSame('120', Setting::value('voucher_default_days'));
        $this->assertSame('5', Setting::value('vaccine_reminder_days'));

        $log = Activity::query()->where('event', 'settings.updated')->latest('id')->firstOrFail();
        $this->assertSame('Agro Firm', $log->old_values['farm_name']);
        $this->assertSame('Green Valley Farm', $log->new_values['farm_name']);
        $this->assertSame($owner->id, $log->causer_id);
    }

    public function test_settings_validation_rejects_invalid_values(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->putJson('/settings', [
            'farm_name' => '',
            'voucher_default_days' => 0,
            'vaccine_reminder_days' => 999,
        ])->assertStatus(422)->assertJsonValidationErrors([
            'farm_name',
            'voucher_default_days',
            'vaccine_reminder_days',
        ]);
    }

    public function test_activity_log_page_lists_audit_entries(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);

        $this->post('/users', [
            'name' => 'Audited Worker',
            'email' => 'audited-worker@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'worker',
            'locale' => 'en',
            'is_active' => '1',
        ]);

        $this->get('/activity-log')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityLog/Index')
                ->where('records.data', fn ($rows): bool => collect($rows)->contains(fn (array $row): bool => $row['event'] === 'user.created'
                    && $row['actor'] === $owner->name
                    && ($row['new_values']['name'] ?? null) === 'Audited Worker'))
            );
    }

    public function test_language_switch_persists_on_user_locale_and_applies(): void
    {
        $worker = $this->userWithRole('worker', ['locale' => 'bn']);

        $this->actingAs($worker)->get('/dashboard')->assertSee('<html lang="bn">', false);

        $this->actingAs($worker)->post('/locale', ['locale' => 'en'])->assertRedirect();

        $this->assertSame('en', $worker->fresh()->locale);
        $this->actingAs($worker)->get('/dashboard')->assertSee('<html lang="en">', false);

        $this->actingAs($worker)->postJson('/locale', ['locale' => 'fr'])->assertStatus(422);
        $this->assertSame('en', $worker->fresh()->locale);
    }
}
