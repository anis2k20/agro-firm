<?php

namespace Tests\Feature\Inertia;

use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Purchase;
use App\Models\Treatment;
use App\Models\VaccineSchedule;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class DailyEntryInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_feedings_index_props_are_whitelisted_and_filterable(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $otherUnit = LivestockUnit::factory()->create(['code' => 'BAT-2026-002']);
        $item = Item::factory()->create(['name_en' => 'Layer feed', 'name_bn' => 'লেয়ার ফিড']);
        $feeding = Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'fed_on' => '2026-01-15',
            'quantity' => '2.000',
            'unit_cost' => '12.5000',
            'total_cost' => '25.00',
            'notes' => 'Morning feed',
            'created_by' => $owner->id,
        ]);
        Feeding::factory()->create([
            'livestock_unit_id' => $otherUnit->id,
            'item_id' => $item->id,
        ]);

        $response = $this->actingAs($owner)->get('/feedings?livestock_unit_id='.$unit->id);

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Feedings/Index')
            ->where('title', __('admin.feedings.title'))
            ->where('hint', __('admin.feedings.quick_hint'))
            ->where('filters.livestock_unit_id', $unit->id)
            ->where('today', now()->toDateString())
            ->where('can.manage', true)
            ->where('can.void', true)
            ->where('can.see_costs', true)
            ->where('urls.index', route('feedings.index'))
            ->where('urls.store', route('feedings.store'))
            ->where('labels.unit_cost', __('admin.feedings.fields.unit_cost'))
            ->where('labels.total_cost', __('admin.feedings.fields.total_cost'))
            ->where('labels.void_action', __('admin.feedings.fields.void_action'))
            ->where('options.units.'.$unit->id, 'BAT-2026-001')
            ->where('options.items.'.$item->id, fn (string $label): bool => str_contains($label, 'Layer feed'))
            ->has('records.data', 1)
            ->where('records.total', 1)
            ->where('records.data.0', function ($row) use ($feeding, $unit): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['id'] === $feeding->id
                    && $data['fed_on'] === '15/01/2026'
                    && $data['livestock_unit_code'] === 'BAT-2026-001'
                    && $data['unit_show_url'] === route('livestock-units.show', $unit)
                    && $data['item_name'] === 'Layer feed'
                    && $data['quantity'] === '2.000'
                    && $data['unit_cost'] === '12.5000'
                    && $data['total_cost'] === '25.00'
                    && $data['notes'] === 'Morning feed'
                    && $data['is_voided'] === false
                    && $data['void_url'] === route('feedings.void', $feeding)
                    && ! array_key_exists('livestock_unit', $data)
                    && ! array_key_exists('item', $data)
                    && ! array_key_exists('creator', $data)
                    && ! array_key_exists('voider', $data);
            })
            ->missing('feedings')
            ->missing('canManage')
        );
    }

    public function test_worker_receives_no_cost_fields_labels_or_void_urls_on_daily_entry_lists(): void
    {
        $worker = $this->userWithRole('worker');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $item = Item::factory()->create(['name_en' => 'Layer feed']);
        $feeding = Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'unit_cost' => '12.5000',
            'total_cost' => '25.00',
        ]);
        $treatment = Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'unit_cost' => '10.0000',
            'total_cost' => '20.00',
            'withdrawal_until' => '2026-01-20',
            'withdrawal_applies_to' => ['milk', 'meat'],
            'next_due_on' => '2026-02-01',
        ]);

        $feedings = $this->actingAs($worker)->get('/feedings');
        $feedings->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Feedings/Index')
            ->where('can.manage', true)
            ->where('can.void', false)
            ->where('can.see_costs', false)
            ->missing('labels.unit_cost')
            ->missing('labels.total_cost')
            ->where('records.data', fn ($rows): bool => collect($rows)->contains(
                fn ($row): bool => ($data = is_array($row) ? $row : $row->toArray())['id'] === $feeding->id
                    && ! array_key_exists('unit_cost', $data)
                    && ! array_key_exists('total_cost', $data)
                    && ! array_key_exists('void_url', $data)
            ))
        );
        $feedings->assertDontSee('12.5000')
            ->assertDontSee('25.00')
            ->assertDontSee(__('admin.feedings.fields.unit_cost'))
            ->assertDontSee(__('admin.feedings.fields.total_cost'));

        $treatments = $this->actingAs($worker)->get('/treatments');
        $treatments->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Treatments/Index')
            ->where('can.manage', true)
            ->where('can.void', false)
            ->where('can.see_costs', false)
            ->missing('labels.unit_cost')
            ->missing('labels.total_cost')
            ->where('records.data', fn ($rows): bool => collect($rows)->contains(
                fn ($row): bool => ($data = is_array($row) ? $row : $row->toArray())['id'] === $treatment->id
                    && ! array_key_exists('unit_cost', $data)
                    && ! array_key_exists('total_cost', $data)
                    && ! array_key_exists('void_url', $data)
            ))
        );
        $treatments->assertDontSee('10.0000')
            ->assertDontSee('20.00')
            ->assertDontSee(__('admin.treatments.fields.unit_cost'))
            ->assertDontSee(__('admin.treatments.fields.total_cost'));
    }

    public function test_owner_treatments_index_exposes_whitelisted_rows_and_withdrawal_labels(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $item = Item::factory()->create(['name_en' => 'Newcastle vaccine']);
        $treatment = Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'kind' => 'vaccination',
            'given_on' => '2026-01-15',
            'dose_text' => '0.5 ml subcutaneous',
            'quantity' => '2.000',
            'unit_cost' => '25.0000',
            'total_cost' => '50.00',
            'withdrawal_until' => '2026-01-22',
            'withdrawal_applies_to' => ['milk', 'meat'],
            'next_due_on' => '2026-02-05',
            'notes' => 'Booster',
        ]);

        $response = $this->actingAs($owner)->get('/treatments');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Treatments/Index')
            ->where('title', __('admin.treatments.title'))
            ->where('hint', __('admin.treatments.quick_hint'))
            ->where('filters.livestock_unit_id', null)
            ->where('today', now()->toDateString())
            ->where('can.manage', true)
            ->where('can.void', true)
            ->where('can.see_costs', true)
            ->where('urls.index', route('treatments.index'))
            ->where('urls.store', route('treatments.store'))
            ->where('options.kinds.vaccination', __('admin.enums.vaccination'))
            ->where('options.withdrawals.milk', __('admin.enums.milk'))
            ->where('labels.unit_cost', __('admin.treatments.fields.unit_cost'))
            ->where('labels.total_cost', __('admin.treatments.fields.total_cost'))
            ->has('records.data', 1)
            ->where('records.data.0', function ($row) use ($treatment, $unit): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['id'] === $treatment->id
                    && $data['given_on'] === '15/01/2026'
                    && $data['livestock_unit_code'] === 'BAT-2026-001'
                    && $data['unit_show_url'] === route('livestock-units.show', $unit)
                    && $data['item_name'] === 'Newcastle vaccine'
                    && $data['kind'] === 'vaccination'
                    && $data['kind_label'] === __('admin.enums.vaccination')
                    && $data['dose_text'] === '0.5 ml subcutaneous'
                    && $data['quantity'] === '2.000'
                    && $data['unit_cost'] === '25.0000'
                    && $data['total_cost'] === '50.00'
                    && $data['withdrawal_until'] === '22/01/2026'
                    && $data['withdrawal_labels'] === [__('admin.enums.milk'), __('admin.enums.meat')]
                    && $data['next_due_on'] === '05/02/2026'
                    && $data['notes'] === 'Booster'
                    && $data['is_voided'] === false
                    && $data['void_url'] === route('treatments.void', $treatment)
                    && ! array_key_exists('livestock_unit', $data)
                    && ! array_key_exists('item', $data);
            })
            ->missing('treatments')
            ->missing('canManage')
        );
    }

    public function test_daily_entry_validation_errors_are_shared_back_to_the_index_pages(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($owner)
            ->from(route('feedings.index'))
            ->post(route('feedings.store'), [
                'livestock_unit_id' => 999999,
                'item_id' => 999999,
                'fed_on' => now()->addDay()->toDateString(),
                'quantity' => '0',
            ])
            ->assertRedirect(route('feedings.index'));

        $this->actingAs($owner)->get(route('feedings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feedings/Index')
                ->has('errors')
                ->has('errors.livestock_unit_id')
                ->has('errors.item_id')
                ->has('errors.fed_on')
                ->has('errors.quantity')
            );

        $this->actingAs($owner)
            ->from(route('treatments.index'))
            ->post(route('treatments.store'), [
                'livestock_unit_id' => $unit->id,
                'item_id' => $item->id,
                'kind' => 'treatment',
                'given_on' => now()->toDateString(),
                'dose_text' => '5 ml',
                'quantity' => '1',
                'withdrawal_until' => now()->addDays(5)->toDateString(),
            ])
            ->assertRedirect(route('treatments.index'));

        $this->actingAs($owner)->get(route('treatments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Treatments/Index')
                ->has('errors.withdrawal_applies_to')
            );

        $this->actingAs($owner)
            ->from(route('treatments.index'))
            ->post(route('treatments.store'), [
                'livestock_unit_id' => $unit->id,
                'item_id' => $item->id,
                'kind' => 'treatment',
                'given_on' => now()->toDateString(),
                'dose_text' => '5 ml',
                'quantity' => '1',
                'withdrawal_until' => now()->toDateString(),
                'withdrawal_applies_to' => ['wool'],
            ])
            ->assertRedirect(route('treatments.index'));

        $this->actingAs($owner)->get(route('treatments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Treatments/Index')
                ->has('errors')
                ->where('errors', function ($errors): bool {
                    $data = is_array($errors) ? $errors : $errors->toArray();

                    return array_key_exists('withdrawal_applies_to.0', $data);
                })
            );
    }

    public function test_feeding_void_requires_reason_and_updates_list_props(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create();
        $item = Item::factory()->create(['reorder_level' => '0.000']);
        $purchase = Purchase::factory()->create();
        app(ItemStockService::class)->recordInflow($item, '100.000', '5.0000', now()->toDateString(), $purchase);

        $this->actingAs($owner)->post(route('feedings.store'), [
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'fed_on' => now()->toDateString(),
            'quantity' => '2',
        ])->assertRedirect(route('feedings.index'));

        $feeding = Feeding::query()->firstOrFail();

        $this->actingAs($owner)
            ->post(route('feedings.void', $feeding), ['void_reason' => 'no'])
            ->assertSessionHasErrors('void_reason');

        $this->actingAs($owner)
            ->post(route('feedings.void', $feeding), ['void_reason' => 'Wrong quantity'])
            ->assertRedirect(route('feedings.index'))
            ->assertSessionHas('status', __('admin.messages.feeding_voided'));

        $this->actingAs($owner)->get(route('feedings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feedings/Index')
                ->where('records.data.0.is_voided', true)
                ->where('records.data.0.void_reason', 'Wrong quantity')
                ->missing('records.data.0.void_url')
            );
    }

    public function test_vaccine_schedule_index_props_and_status_flow(): void
    {
        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'BAT-2026-001']);
        $item = Item::factory()->create(['name_en' => 'Newcastle vaccine']);
        $pending = VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $item->id,
            'title' => 'Newcastle booster',
            'due_on' => '2026-01-10',
            'status' => 'pending',
        ]);
        VaccineSchedule::factory()->create([
            'livestock_unit_id' => $unit->id,
            'title' => 'Done vaccine',
            'due_on' => '2026-01-20',
            'status' => 'done',
        ]);

        $response = $this->actingAs($owner)->get(route('vaccine-schedules.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('VaccineSchedules/Index')
            ->where('title', __('admin.vaccine_schedules.title'))
            ->where('hint', __('admin.vaccine_schedules.create_hint'))
            ->where('today', now()->toDateString())
            ->where('can.manage', true)
            ->where('urls.index', route('vaccine-schedules.index'))
            ->where('urls.store', route('vaccine-schedules.store'))
            ->where('labels.mark_done', __('admin.vaccine_schedules.fields.mark_done'))
            ->where('labels.mark_skipped', __('admin.vaccine_schedules.fields.mark_skipped'))
            ->where('options.units.'.$unit->id, 'BAT-2026-001')
            ->where('options.items.'.$item->id, 'Newcastle vaccine')
            ->has('records.data', 2)
            ->where('records.data.0', function ($row) use ($pending, $unit): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['id'] === $pending->id
                    && $data['livestock_unit_code'] === 'BAT-2026-001'
                    && $data['unit_show_url'] === route('livestock-units.show', $unit)
                    && $data['title'] === 'Newcastle booster'
                    && $data['item_name'] === 'Newcastle vaccine'
                    && $data['due_on'] === '10/01/2026'
                    && $data['status'] === 'pending'
                    && $data['status_label'] === __('admin.enums.pending')
                    && $data['status_url'] === route('vaccine-schedules.status', $pending)
                    && ! array_key_exists('livestock_unit', $data)
                    && ! array_key_exists('item', $data);
            })
            ->where('records.data.1.status', 'done')
            ->where('records.data.1.status_label', __('admin.enums.done'))
            ->missing('records.data.1.status_url')
            ->missing('schedules')
            ->missing('canManage')
        );

        $this->actingAs($owner)
            ->post(route('vaccine-schedules.status', $pending), ['status' => 'done'])
            ->assertRedirect(route('vaccine-schedules.index'))
            ->assertSessionHas('status', __('admin.messages.vaccine_schedule_updated'));

        $this->actingAs($owner)->get(route('vaccine-schedules.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('VaccineSchedules/Index')
                ->where('records.data', fn ($rows): bool => collect($rows)->contains(
                    fn ($row): bool => ($data = is_array($row) ? $row : $row->toArray())['id'] === $pending->id
                        && $data['status'] === 'done'
                        && ! array_key_exists('status_url', $data)
                ))
            );
    }

    public function test_guests_are_redirected_and_cashier_is_forbidden_from_daily_entry_pages(): void
    {
        foreach (['/feedings', '/treatments', '/vaccine-schedules'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }

        $cashier = $this->userWithRole('cashier');

        foreach (['/feedings', '/treatments', '/vaccine-schedules'] as $path) {
            $this->actingAs($cashier)->get($path)->assertForbidden();
        }
    }
}
