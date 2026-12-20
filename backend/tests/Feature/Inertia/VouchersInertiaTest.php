<?php

namespace Tests\Feature\Inertia;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Services\Accounting\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class VouchersInertiaTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_index_props_are_whitelisted_and_searchable_by_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);
        $service = app(VoucherService::class);
        $rahim = Customer::factory()->create(['name' => 'Rahim Traders', 'phone' => '01711111111']);
        $karim = Customer::factory()->create(['name' => 'Karim Store', 'phone' => '01722222222']);

        $issued = $service->issue($rahim, '500.00', now()->toDateString());
        $other = $service->issue($karim, '250.00', now()->toDateString());
        $other->update(['status' => 'cancelled']);

        $this->actingAs($owner)->get(route('vouchers.index', ['q' => $issued->code]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Index')
                ->where('title', __('admin.vouchers.title'))
                ->where('hint', __('admin.vouchers.hint'))
                ->where('filters.q', $issued->code)
                ->where('filters.status', '')
                ->where('can.issue', true)
                ->where('urls.index', route('vouchers.index'))
                ->where('urls.create', route('vouchers.create'))
                ->where('labels.new', __('admin.vouchers.new'))
                ->where('labels.code', __('admin.vouchers.fields.code'))
                ->where('options.statuses.active', __('admin.enums.active'))
                ->has('records.data', 1)
                ->where('records.data.0', function ($row) use ($issued): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'amount',
                        'balance',
                        'code',
                        'customer_name',
                        'expires_on',
                        'id',
                        'is_active',
                        'issued_on',
                        'show_url',
                        'status',
                        'status_label',
                    ]
                        && $data['id'] === $issued->id
                        && $data['code'] === $issued->code
                        && $data['customer_name'] === 'Rahim Traders'
                        && $data['amount'] === '500.00'
                        && $data['balance'] === '500.00'
                        && $data['issued_on'] === now()->format('d/m/Y')
                        && $data['expires_on'] === now()->addDays(90)->format('d/m/Y')
                        && $data['status'] === 'active'
                        && $data['is_active'] === true
                        && $data['show_url'] === route('vouchers.show', $issued)
                        && ! array_key_exists('customer', $data);
                })
                ->missing('vouchers')
                ->missing('balances')
            );

        $this->actingAs($owner)->get(route('vouchers.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Index')
                ->where('filters.status', 'cancelled')
                ->has('records.data', 1)
                ->where('records.data.0.code', $other->code)
                ->where('records.data.0.is_active', false)
            );

        $this->actingAs($owner)->get(route('vouchers.index', ['status' => 'bogus']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Index')
                ->where('filters.status', '')
                ->has('records.data', 2)
            );
    }

    public function test_create_props_are_whitelisted_and_customer_selection_is_preserved(): void
    {
        $owner = $this->userWithRole('owner');
        $active = Customer::factory()->create(['name' => 'Rahim Traders', 'phone' => '01711111111']);
        $inactive = Customer::factory()->create(['name' => 'Old Store', 'is_active' => false]);

        $this->actingAs($owner)->get(route('vouchers.create', ['customer_id' => $active->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Create')
                ->where('title', __('admin.vouchers.create_title'))
                ->where('hint', __('admin.vouchers.create_hint'))
                ->where('today', now()->toDateString())
                ->where('defaults.customer_id', $active->id)
                ->where('defaults.issued_on', now()->toDateString())
                ->where('defaults.expires_on', now()->addDays(90)->toDateString())
                ->where('options.customers.'.$active->id, 'Rahim Traders (01711111111)')
                ->missing('options.customers.'.$inactive->id)
                ->where('urls.store', route('vouchers.store'))
                ->where('urls.index', route('vouchers.index'))
                ->where('labels.submit', __('admin.vouchers.new'))
                ->where('labels.expires_on_hint', __('admin.vouchers.fields.expires_on_hint'))
                ->missing('customerOptions')
                ->missing('selectedCustomerId')
            );

        $this->actingAs($owner)->get(route('vouchers.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Create')
                ->where('defaults.customer_id', null)
            );
    }

    public function test_show_props_are_whitelisted_and_cancel_flow_updates_props(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);
        $customer = Customer::factory()->create(['name' => 'Voucher Buyer']);
        $voucher = app(VoucherService::class)->issue($customer, '500.00', now()->toDateString(), VoucherSource::Manual, null, 'Goodwill voucher');

        $this->actingAs($owner)->get(route('vouchers.show', $voucher))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Show')
                ->where('title', __('admin.vouchers.detail_title', ['code' => $voucher->code]))
                ->where('voucher.id', $voucher->id)
                ->where('voucher.code', $voucher->code)
                ->where('voucher.customer_name', 'Voucher Buyer')
                ->where('voucher.customer_url', route('customers.show', $customer))
                ->where('voucher.amount', '500.00')
                ->where('voucher.balance', '500.00')
                ->where('voucher.issued_on', now()->format('d/m/Y'))
                ->where('voucher.expires_on', now()->addDays(90)->format('d/m/Y'))
                ->where('voucher.status', 'active')
                ->where('voucher.status_label', __('admin.enums.active'))
                ->where('voucher.source', 'manual')
                ->where('voucher.source_label', __('admin.enums.manual'))
                ->where('voucher.created_by_name', $owner->name)
                ->where('voucher.notes', 'Goodwill voucher')
                ->missing('voucher.customer')
                ->missing('voucher.creator')
                ->missing('voucher.created_by')
                ->has('redemptions', 0)
                ->where('can.cancel', true)
                ->where('urls.index', route('vouchers.index'))
                ->where('urls.cancel', route('vouchers.cancel', $voucher))
                ->where('labels.cancel_action', __('admin.vouchers.fields.cancel_action'))
                ->where('labels.cancel_hint', __('admin.vouchers.fields.cancel_hint'))
            );

        $this->actingAs($owner)
            ->post(route('vouchers.cancel', $voucher))
            ->assertRedirect(route('vouchers.show', $voucher))
            ->assertSessionHas('status', __('admin.messages.voucher_cancelled'));

        $this->actingAs($owner)->get(route('vouchers.show', $voucher))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Show')
                ->where('voucher.status', 'cancelled')
                ->where('voucher.status_label', __('admin.enums.cancelled'))
                ->where('can.cancel', false)
                ->missing('urls.cancel')
                ->missing('labels.cancel_action')
                ->missing('labels.cancel_hint')
            );

        $this->actingAs($owner)
            ->post(route('vouchers.cancel', $voucher))
            ->assertSessionHasErrors('voucher');
    }

    public function test_show_props_include_redemptions_and_block_cancel(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create(['name' => 'Voucher Buyer']);
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Farm Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, $unit, '100', now()->subDay()->toDateString());

        $this->actingAs($owner);
        $voucher = app(VoucherService::class)->issue($customer, '500.00', now()->toDateString());

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '30', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => now()->toDateString(),
                'payments' => [[
                    'method' => 'voucher',
                    'amount' => '300.00',
                    'voucher_code' => $voucher->code,
                ]],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->orderByDesc('id')->firstOrFail();

        $this->actingAs($owner)->get(route('vouchers.show', $voucher))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Show')
                ->where('voucher.balance', '200.00')
                ->has('redemptions', 1)
                ->where('redemptions.0.sale_invoice_no', $sale->invoice_no)
                ->where('redemptions.0.sale_url', route('sales.show', $sale))
                ->where('redemptions.0.amount', '300.00')
                ->where('redemptions.0.redeemed_on', now()->format('d/m/Y'))
                ->where('redemptions.0.reversed_at', null)
                ->where('can.cancel', false)
                ->missing('urls.cancel')
                ->missing('labels.cancel_action')
            );
    }

    public function test_validation_errors_are_shared_back_to_create_page(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from(route('vouchers.create'))
            ->post(route('vouchers.store'), [
                'customer_id' => 999999,
                'amount' => '0',
                'issued_on' => now()->addDay()->toDateString(),
                'expires_on' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect(route('vouchers.create'));

        $this->actingAs($owner)->get(route('vouchers.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vouchers/Create')
                ->has('errors.customer_id')
                ->has('errors.amount')
                ->has('errors.issued_on')
                ->has('errors.expires_on')
            );
    }

    public function test_guests_wrong_roles_and_missing_vouchers_are_blocked(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);
        $voucher = app(VoucherService::class)->issue(Customer::factory()->create(), '100.00', now()->toDateString());
        $this->app['auth']->forgetGuards();

        $this->get(route('vouchers.index'))->assertRedirect(route('login'));
        $this->get(route('vouchers.create'))->assertRedirect(route('login'));
        $this->get(route('vouchers.show', $voucher))->assertRedirect(route('login'));
        $this->post(route('vouchers.store'), [])->assertRedirect(route('login'));
        $this->post(route('vouchers.cancel', $voucher))->assertRedirect(route('login'));

        foreach (['worker', 'cashier'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('vouchers.index'))->assertForbidden();
            $this->actingAs($user)->get(route('vouchers.create'))->assertForbidden();
            $this->actingAs($user)->get(route('vouchers.show', $voucher))->assertForbidden();
            $this->actingAs($user)->post(route('vouchers.store'), [])->assertForbidden();
            $this->actingAs($user)->post(route('vouchers.cancel', $voucher))->assertForbidden();
        }

        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->get('/vouchers/999999')->assertNotFound();
        $this->actingAs($owner)->post('/vouchers/999999/cancel')->assertNotFound();

        $this->actingAs($owner)->postJson(route('vouchers.store'), [
            'customer_id' => 999999,
            'amount' => '0',
            'issued_on' => 'not-a-date',
        ])->assertStatus(422);
    }
}
