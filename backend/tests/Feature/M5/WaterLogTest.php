<?php

namespace Tests\Feature\M5;

use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\WaterLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class WaterLogTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_water_log_records_readings_and_audits_creation(): void
    {
        $owner = $this->userWithRole('owner');
        $pond = Pond::factory()->create();
        $unit = LivestockUnit::factory()->create();

        $this->actingAs($owner)->post(route('water-logs.store'), [
            'pond_id' => $pond->id,
            'livestock_unit_id' => $unit->id,
            'logged_on' => now()->toDateString(),
            'ph' => '7.5',
            'temperature_c' => '27.4',
            'dissolved_oxygen' => '6.25',
            'notes' => 'Clear water',
        ])->assertRedirect(route('water-logs.index'));

        $log = WaterLog::query()->firstOrFail();
        $this->assertSame('7.50', $log->ph);
        $this->assertSame('27.4', $log->temperature_c);
        $this->assertSame('6.25', $log->dissolved_oxygen);
        $this->assertSame($owner->id, $log->created_by);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'water_logs.created',
            'subject_type' => $log->getMorphClass(),
            'subject_id' => $log->id,
        ]);
    }

    public function test_water_log_optional_readings_can_be_blank(): void
    {
        $worker = $this->userWithRole('worker');
        $pond = Pond::factory()->create();

        $this->actingAs($worker)->post(route('water-logs.store'), [
            'pond_id' => $pond->id,
            'logged_on' => now()->toDateString(),
            'ph' => '',
            'temperature_c' => '',
            'dissolved_oxygen' => '',
            'notes' => '',
        ])->assertRedirect(route('water-logs.index'));

        $log = WaterLog::query()->firstOrFail();
        $this->assertNull($log->ph);
        $this->assertNull($log->temperature_c);
        $this->assertNull($log->dissolved_oxygen);
        $this->assertNull($log->livestock_unit_id);
    }

    public function test_water_log_validation_rejects_out_of_range_values(): void
    {
        $worker = $this->userWithRole('worker');
        $pond = Pond::factory()->create();

        $this->actingAs($worker)->post(route('water-logs.store'), [
            'pond_id' => 999999,
            'livestock_unit_id' => 999999,
            'logged_on' => now()->addDay()->toDateString(),
            'ph' => '15',
            'temperature_c' => '101',
            'dissolved_oxygen' => '-1',
            'notes' => str_repeat('x', 2001),
        ])->assertSessionHasErrors([
            'pond_id',
            'livestock_unit_id',
            'logged_on',
            'ph',
            'temperature_c',
            'dissolved_oxygen',
            'notes',
        ]);

        $this->assertSame(0, WaterLog::query()->count());
    }
}
