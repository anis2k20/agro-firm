<?php

namespace Tests\Feature\Inertia;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SettingsInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_sees_whitelisted_settings_props_with_defaults(): void
    {
        $owner = $this->userWithRole('owner');

        $response = $this->actingAs($owner)->get(route('settings.edit'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Edit')
            ->where('title', __('admin.settings.title'))
            ->where('values', [
                'farm_name' => 'Agro Firm',
                'address' => '',
                'phone' => '',
                'receipt_footer' => '',
                'voucher_default_days' => '90',
                'vaccine_reminder_days' => '3',
            ])
            ->where('urls.update', route('settings.update'))
            ->where('labels.title', __('admin.settings.title'))
            ->where('labels.farm_name', __('admin.settings.farm_name'))
            ->where('labels.address', __('admin.settings.address'))
            ->where('labels.phone', __('admin.settings.phone'))
            ->where('labels.receipt_footer', __('admin.settings.receipt_footer'))
            ->where('labels.voucher_default_days', __('admin.settings.voucher_default_days'))
            ->where('labels.vaccine_reminder_days', __('admin.settings.vaccine_reminder_days'))
            ->where('labels.save', __('admin.common.save'))
            ->missing('settings')
            ->missing('user')
        );
    }

    public function test_settings_props_reflect_stored_values(): void
    {
        $owner = $this->userWithRole('owner');
        Setting::query()->create(['key' => 'farm_name', 'value' => 'Green Valley Farm']);
        Setting::query()->create(['key' => 'voucher_default_days', 'value' => '120']);

        $this->actingAs($owner)->get(route('settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Edit')
                ->where('values.farm_name', 'Green Valley Farm')
                ->where('values.voucher_default_days', '120')
                ->where('values.vaccine_reminder_days', '3')
            );
    }

    public function test_validation_errors_are_shared_back_to_the_edit_form(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from(route('settings.edit'))
            ->put(route('settings.update'), [
                'farm_name' => '',
                'address' => str_repeat('a', 501),
                'phone' => str_repeat('1', 31),
                'receipt_footer' => str_repeat('f', 256),
                'voucher_default_days' => 0,
                'vaccine_reminder_days' => 999,
            ])
            ->assertRedirect(route('settings.edit'));

        $this->actingAs($owner)->get(route('settings.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Edit')
                ->has('errors')
                ->has('errors.farm_name')
                ->has('errors.address')
                ->has('errors.phone')
                ->has('errors.receipt_footer')
                ->has('errors.voucher_default_days')
                ->has('errors.vaccine_reminder_days')
            );
    }

    public function test_successful_update_redirects_back_with_flash_status(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->put(route('settings.update'), [
            'farm_name' => 'Green Valley Farm',
            'address' => 'Savar, Dhaka',
            'phone' => '01700000000',
            'receipt_footer' => 'Thank you',
            'voucher_default_days' => 120,
            'vaccine_reminder_days' => 5,
        ])->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', __('admin.messages.settings_updated'));

        $this->assertSame('Green Valley Farm', Setting::value('farm_name'));
    }

    public function test_non_owner_roles_cannot_access_settings_pages(): void
    {
        foreach (['manager', 'cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('settings.edit'))->assertForbidden();
            $this->actingAs($user)->put(route('settings.update'), [
                'farm_name' => 'Hacked Farm',
                'voucher_default_days' => 90,
                'vaccine_reminder_days' => 3,
            ])->assertForbidden();
        }
    }
}
