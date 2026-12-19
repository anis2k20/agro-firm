<?php

namespace Tests\Feature\M5;

use App\Enums\TreatmentKind;
use App\Enums\VaccineScheduleStatus;
use App\Models\Activity;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\VaccineSchedule;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class VaccineScheduleReminderTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_vaccine_schedule_can_be_created_and_marked_done_or_skipped(): void
    {
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create();
        $vaccine = Item::factory()->create();

        $this->actingAs($worker)->get(route('vaccine-schedules.index'))->assertOk();

        $this->actingAs($worker)->post(route('vaccine-schedules.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $vaccine->id,
            'title' => 'Newcastle booster',
            'due_on' => now()->addDays(5)->toDateString(),
        ])->assertRedirect(route('vaccine-schedules.index'));

        $schedule = VaccineSchedule::query()->firstOrFail();
        $this->assertSame(VaccineScheduleStatus::Pending, $schedule->status);
        $this->assertSame($worker->id, $schedule->created_by);

        $treatment = Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'kind' => TreatmentKind::Vaccination->value,
        ]);

        $this->actingAs($worker)->post(route('vaccine-schedules.status', $schedule), [
            'status' => VaccineScheduleStatus::Done->value,
            'treatment_id' => $treatment->id,
        ])->assertRedirect(route('vaccine-schedules.index'));

        $schedule->refresh();
        $this->assertSame(VaccineScheduleStatus::Done, $schedule->status);
        $this->assertSame($treatment->id, $schedule->treatment_id);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'vaccine_schedules.updated',
            'subject_type' => $schedule->getMorphClass(),
            'subject_id' => $schedule->id,
        ]);

        // Already resolved schedules cannot transition again.
        $this->actingAs($worker)->post(route('vaccine-schedules.status', $schedule), [
            'status' => VaccineScheduleStatus::Skipped->value,
        ])->assertSessionHasErrors('status');

        $second = VaccineSchedule::factory()->create(['livestock_unit_id' => $unit->id]);

        $this->actingAs($worker)->post(route('vaccine-schedules.status', $second), [
            'status' => VaccineScheduleStatus::Skipped->value,
        ])->assertRedirect(route('vaccine-schedules.index'));

        $this->assertSame(VaccineScheduleStatus::Skipped, $second->fresh()->status);
    }

    public function test_schedule_status_rejects_treatment_from_another_unit_and_invalid_input(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $otherUnit = LivestockUnit::factory()->create();
        $schedule = VaccineSchedule::factory()->create(['livestock_unit_id' => $unit->id]);
        $otherTreatment = Treatment::factory()->create(['livestock_unit_id' => $otherUnit->id]);

        $this->actingAs($owner)->post(route('vaccine-schedules.status', $schedule), [
            'status' => VaccineScheduleStatus::Done->value,
            'treatment_id' => $otherTreatment->id,
        ])->assertSessionHasErrors('treatment_id');

        $this->assertSame(VaccineScheduleStatus::Pending, $schedule->fresh()->status);

        $this->actingAs($owner)->post(route('vaccine-schedules.store'), [
            'livestock_unit_id' => 999999,
            'item_id' => 999999,
            'title' => '',
            'due_on' => 'not-a-date',
        ])->assertSessionHasErrors(['livestock_unit_id', 'item_id', 'title', 'due_on']);

        $this->actingAs($owner)->post(route('vaccine-schedules.status', $schedule), [
            'status' => 'pending',
        ])->assertSessionHasErrors('status');
    }

    public function test_reminder_command_outputs_due_vaccines_and_low_stock_and_dedupes_daily_alerts(): void
    {
        app()->setLocale('en');
        $owner = $this->userWithRole('owner');

        Setting::query()->updateOrCreate(
            ['key' => 'vaccine_reminder_days'],
            ['value' => '3'],
        );

        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);

        $overdue = VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Newcastle overdue',
            'due_on' => now()->subDay()->toDateString(),
        ]);
        $upcoming = VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Fowl pox upcoming',
            'due_on' => now()->addDays(2)->toDateString(),
        ]);
        $farFuture = VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Far future vaccine',
            'due_on' => now()->addDays(10)->toDateString(),
        ]);
        $done = VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Done vaccine',
            'due_on' => now()->addDay()->toDateString(),
            'status' => VaccineScheduleStatus::Done->value,
        ]);

        $low = Item::factory()->create([
            'name_en' => 'Layer feed low',
            'reorder_level' => '10.000',
        ]);
        $healthy = Item::factory()->create([
            'name_en' => 'Healthy item',
            'reorder_level' => '0.000',
        ]);

        // Low item has stock 5 (<= 10); healthy item has 20 (> 0).
        $purchase = Purchase::factory()->create();
        $stockService = app(ItemStockService::class);
        $stockService->recordInflow($low, '5.000', '10.0000', now()->toDateString(), $purchase);
        $stockService->recordInflow($healthy, '20.000', '10.0000', now()->toDateString(), $purchase);

        $this->artisan('reminders:run')
            ->expectsOutputToContain('Newcastle overdue')
            ->expectsOutputToContain('overdue')
            ->expectsOutputToContain('Fowl pox upcoming')
            ->expectsOutputToContain('upcoming')
            ->expectsOutputToContain('Layer feed low')
            ->expectsOutputToContain('Low stock:')
            ->expectsOutputToContain('Reminders: 2 vaccine(s), 1 low-stock item(s)')
            ->doesntExpectOutputToContain('Far future vaccine')
            ->doesntExpectOutputToContain('Done vaccine')
            ->assertSuccessful();

        $alerts = Activity::query()->where('log_name', 'reminder')->get();
        $this->assertCount(3, $alerts);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'reminder',
            'event' => 'reminders.vaccine_due',
            'subject_type' => $overdue->getMorphClass(),
            'subject_id' => $overdue->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'reminder',
            'event' => 'reminders.vaccine_due',
            'subject_type' => $upcoming->getMorphClass(),
            'subject_id' => $upcoming->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'reminder',
            'event' => 'reminders.low_stock',
            'subject_type' => $low->getMorphClass(),
            'subject_id' => $low->id,
        ]);
        $this->assertDatabaseMissing('activity_log', [
            'event' => 'reminders.vaccine_due',
            'subject_id' => $farFuture->id,
        ]);
        $this->assertDatabaseMissing('activity_log', [
            'event' => 'reminders.vaccine_due',
            'subject_id' => $done->id,
        ]);

        // Running again the same day does not duplicate alerts.
        $this->artisan('reminders:run')->assertSuccessful();
        $this->assertSame(3, Activity::query()->where('log_name', 'reminder')->count());

        // No reminders prints the dedicated message.
        VaccineSchedule::query()->update(['status' => VaccineScheduleStatus::Done->value]);
        $stockService->recordInflow($low, '100.000', '10.0000', now()->toDateString(), $purchase);
        $this->artisan('reminders:run')
            ->expectsOutputToContain('No reminders found.')
            ->assertSuccessful();
    }
}
