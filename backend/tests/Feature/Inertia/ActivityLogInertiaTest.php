<?php

namespace Tests\Feature\Inertia;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ActivityLogInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_sees_whitelisted_activity_rows(): void
    {
        $owner = $this->userWithRole('owner');
        $target = $this->userWithRole('cashier', ['name' => 'Cashier One']);

        $activity = Activity::create([
            'log_name' => 'audit',
            'description' => 'user.updated',
            'event' => 'user.updated',
            'subject_type' => $target->getMorphClass(),
            'subject_id' => $target->id,
            'causer_type' => $owner->getMorphClass(),
            'causer_id' => $owner->id,
            'attribute_changes' => ['old' => ['name' => 'Old'], 'attributes' => ['name' => 'Cashier One']],
            'properties' => ['old' => ['name' => 'Old'], 'new' => ['name' => 'Cashier One']],
            'old_values' => ['name' => 'Old'],
            'new_values' => ['name' => 'Cashier One'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
        ]);

        $response = $this->actingAs($owner)->get(route('activity-log.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('ActivityLog/Index')
            ->where('title', __('admin.activity_log.title'))
            ->has('records.data', 1)
            ->where('records.data.0.id', $activity->id)
            ->where('records.data.0.event', 'user.updated')
            ->where('records.data.0.actor', $owner->name)
            ->where('records.data.0.subject_type', 'User')
            ->where('records.data.0.subject_id', $target->id)
            ->where('records.data.0.ip_address', '127.0.0.1')
            ->where('records.data.0.old_values', ['name' => 'Old'])
            ->where('records.data.0.new_values', ['name' => 'Cashier One'])
            ->missing('records.data.0.properties')
            ->missing('records.data.0.attribute_changes')
            ->missing('records.data.0.user_agent')
            ->missing('records.data.0.causer')
            ->missing('records.data.0.causer_id')
            ->missing('records.data.0.subject')
        );

        $response->assertDontSee('Test Agent');
    }

    public function test_system_rows_have_no_actor(): void
    {
        $owner = $this->userWithRole('owner');

        Activity::create([
            'log_name' => 'audit',
            'description' => 'system.task',
            'event' => 'system.task',
            'old_values' => [],
            'new_values' => [],
        ]);

        $this->actingAs($owner)->get(route('activity-log.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityLog/Index')
                ->where('records.data.0.actor', null)
                ->where('records.data.0.subject_type', null)
                ->where('records.data.0.subject_id', null)
                ->where('records.data.0.old_values', [])
                ->where('records.data.0.new_values', [])
            );
    }

    public function test_non_owner_roles_cannot_access_the_activity_log(): void
    {
        foreach (['manager', 'cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('activity-log.index'))->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('activity-log.index'))->assertRedirect(route('login'));
    }

    public function test_activity_log_is_paginated_and_read_only(): void
    {
        $owner = $this->userWithRole('owner');

        for ($i = 1; $i <= 21; $i++) {
            Activity::create([
                'log_name' => 'audit',
                'description' => 'seed.'.$i,
                'event' => 'seed.'.$i,
                'old_values' => [],
                'new_values' => [],
            ]);
        }

        $this->actingAs($owner)->get(route('activity-log.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityLog/Index')
                ->has('records.data', 20)
                ->where('records.total', 21)
                ->where('records.current_page', 1)
                ->where('records.per_page', 20)
            );

        $this->actingAs($owner)->post(route('activity-log.index'))->assertStatus(405);
        $this->actingAs($owner)->put(route('activity-log.index'))->assertStatus(405);
        $this->actingAs($owner)->delete(route('activity-log.index'))->assertStatus(405);

        $this->assertSame(21, Activity::query()->count());
        $this->assertTrue(User::query()->whereKey($owner->id)->exists());
    }
}
