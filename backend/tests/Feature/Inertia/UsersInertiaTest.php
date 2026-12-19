<?php

namespace Tests\Feature\Inertia;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class UsersInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_sees_whitelisted_users_index_props(): void
    {
        $owner = $this->userWithRole('owner');
        $target = $this->userWithRole('cashier', ['name' => 'Cashier One', 'email' => 'cashier-one@example.com']);

        $response = $this->actingAs($owner)->get(route('users.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Users/Index')
            ->where('title', __('admin.users.title'))
            ->where('can', ['create' => true, 'update' => true, 'delete' => true])
            ->has('records.data', 2)
            ->where('records.data', fn ($rows): bool => collect($rows)->contains(fn (array $row): bool => $row['id'] === $target->id
                && $row['email'] === 'cashier-one@example.com'
                && $row['role'] === 'cashier'
                && $row['edit_url'] === route('users.edit', $target)
                && $row['destroy_url'] === route('users.destroy', $target)
                && ! array_key_exists('password', $row)
                && ! array_key_exists('remember_token', $row)))
            ->missing('records.data.0.password')
            ->missing('records.data.0.remember_token')
            ->missing('records.data.0.two_factor_secret')
            ->missing('records.data.0.two_factor_recovery_codes')
        );

        $response->assertDontSee('remember_token')
            ->assertDontSee('two_factor_secret');
    }

    public function test_owner_edit_form_props_exclude_password_and_unknown_fields(): void
    {
        $owner = $this->userWithRole('owner');
        $target = $this->userWithRole('manager', ['name' => 'Manager One', 'email' => 'manager-one@example.com']);

        $response = $this->actingAs($owner)->get(route('users.edit', $target));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Users/Edit')
            ->where('title', __('admin.users.edit_title'))
            ->where('record.id', $target->id)
            ->where('record.name', 'Manager One')
            ->where('record.email', 'manager-one@example.com')
            ->where('record.role', 'manager')
            ->where('record.locale', 'en')
            ->where('record.is_active', true)
            ->where('urls.update', route('users.update', $target))
            ->where('urls.index', route('users.index'))
            ->has('roles', 4)
            ->missing('record.password')
            ->missing('record.remember_token')
            ->missing('record.two_factor_secret')
            ->missing('record.two_factor_recovery_codes')
            ->missing('user')
        );

        $response->assertDontSee('remember_token');
    }

    public function test_create_form_props_exclude_raw_user_model(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get(route('users.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Create')
                ->where('title', __('admin.users.create_title'))
                ->where('record.is_active', true)
                ->where('record.locale', 'bn')
                ->has('roles', 4)
                ->where('urls.store', route('users.store'))
                ->missing('user')
                ->missing('record.password')
            );
    }

    public function test_validation_errors_are_shared_back_to_the_edit_form(): void
    {
        $owner = $this->userWithRole('owner');
        $target = $this->userWithRole('cashier');

        $this->actingAs($owner)
            ->from(route('users.edit', $target))
            ->put(route('users.update', $target), [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'role' => 'unknown',
                'locale' => 'fr',
                'is_active' => 'maybe',
            ])
            ->assertRedirect(route('users.edit', $target));

        $this->actingAs($owner)->get(route('users.edit', $target))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Edit')
                ->has('errors')
                ->has('errors.name')
                ->has('errors.email')
                ->has('errors.password')
                ->has('errors.role')
                ->has('errors.locale')
                ->has('errors.is_active')
            );
    }

    public function test_non_owner_roles_cannot_access_user_pages(): void
    {
        $target = $this->userWithRole('owner');

        foreach (['manager', 'cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('users.create'))->assertForbidden();
            $this->actingAs($user)->get(route('users.edit', $target))->assertForbidden();
        }
    }

    public function test_owner_row_omits_self_delete_url(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->where('records.data.0.id', $owner->id)
                ->missing('records.data.0.destroy_url')
            );

        $this->assertTrue(User::query()->whereKey($owner->id)->exists());
    }
}
