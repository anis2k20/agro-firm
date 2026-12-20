<?php

namespace Tests\Feature\Inertia;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedger;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BuildsPortalData;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class CustomersInertiaTest extends TestCase
{
    use BuildsPortalData, BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_owner_index_props_are_whitelisted_and_search_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $rahim = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Rahim Traders',
            'phone' => '01711111111',
        ]);
        Customer::factory()->create([
            'name' => 'Karim Store',
            'phone' => '01722222222',
        ]);

        $this->actingAs($owner)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Rahim Traders')
            ->assertSee('Karim Store')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Index')
                ->where('title', __('admin.customers.title'))
                ->where('hint', __('admin.customers.hint'))
                ->where('filters.q', '')
                ->where('can.manage', true)
                ->where('can.delete', true)
                ->where('urls.index', route('customers.index'))
                ->where('urls.create', route('customers.create'))
                ->where('labels.new', __('admin.customers.new'))
                ->where('labels.cancel', __('admin.common.cancel'))
                ->where('labels.credit_limit', __('admin.customers.fields.credit_limit'))
                ->has('records.data', 2)
                ->where('records.data', function ($rows) use ($rahim): bool {
                    $rows = collect($rows)->map(fn ($row): array => is_array($row) ? $row : $row->toArray());
                    $row = $rows->firstWhere('id', $rahim->id);

                    if ($row === null) {
                        return false;
                    }

                    $keys = array_keys($row);
                    sort($keys);

                    return $keys === [
                        'address',
                        'credit_limit',
                        'destroy_url',
                        'edit_url',
                        'id',
                        'is_active',
                        'name',
                        'phone',
                        'show_url',
                    ]
                        && $row['credit_limit'] === '5000.00'
                        && $row['show_url'] === route('customers.show', $rahim)
                        && $row['edit_url'] === route('customers.edit', $rahim)
                        && $row['destroy_url'] === route('customers.destroy', $rahim)
                        && ! array_key_exists('sales_count', $row)
                        && ! array_key_exists('notes', $row)
                        && ! array_key_exists('created_at', $row);
                })
                ->missing('customers')
                ->missing('search')
            );

        $this->actingAs($owner)->get(route('customers.index', ['q' => 'Rahim']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Index')
                ->where('filters.q', 'Rahim')
                ->has('records.data', 1)
                ->where('records.data.0.name', 'Rahim Traders')
            );
    }

    public function test_cashier_index_omits_credit_limit(): void
    {
        $cashier = $this->userWithRole('cashier');
        Customer::factory()->withCreditLimit('5000.00')->create(['name' => 'Credit Buyer']);

        $this->actingAs($cashier)->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee('5000.00')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Index')
                ->where('can.manage', true)
                ->where('can.delete', true)
                ->missing('labels.credit_limit')
                ->where('records.data', function ($rows): bool {
                    $rows = collect($rows)->map(fn ($row): array => is_array($row) ? $row : $row->toArray());

                    return $rows->isNotEmpty()
                        && $rows->every(fn (array $row): bool => ! array_key_exists('credit_limit', $row));
                })
            );
    }

    public function test_owner_show_exposes_all_sections_with_whitelisted_props(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Rahim Traders',
            'phone' => '01712345678',
            'address' => 'Savar, Dhaka',
            'notes' => 'Weekly buyer',
        ]);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $voucher = app(VoucherService::class)->issue($customer, '300.00', '2026-12-16', VoucherSource::Manual);
        $this->createPortalAccount($customer, [
            'phone' => '01712345678',
            'password' => 'secret123',
            'last_login_at' => '2026-12-16 10:30:00',
        ]);

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Rahim Traders')
            ->assertSee($sale->invoice_no)
            ->assertSee($voucher->code)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('title', __('admin.customers.show_title', ['name' => 'Rahim Traders']))
                ->where('today', now()->toDateString())
                ->where('customer', function ($row): bool {
                    $row = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($row);
                    sort($keys);

                    return $keys === [
                        'address',
                        'credit_limit',
                        'id',
                        'is_active',
                        'name',
                        'notes',
                        'phone',
                    ]
                        && $row['name'] === 'Rahim Traders'
                        && $row['credit_limit'] === '5000.00'
                        && $row['is_active'] === true;
                })
                ->missing('customer.sales')
                ->missing('customer.vouchers')
                ->missing('customer.portalAccount')
                ->missing('customer.ledgerEntries')
                ->where('summary.current_due', '500.00')
                ->where('summary.voucher_balance', '300.00')
                ->has('sales', 1)
                ->where('sales.0', function ($row) use ($sale): bool {
                    $row = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($row);
                    sort($keys);

                    return $keys === [
                        'id',
                        'invoice_no',
                        'is_cancelled',
                        'outstanding',
                        'show_url',
                        'sold_on',
                        'status',
                        'status_label',
                        'total',
                    ]
                        && $row['id'] === $sale->id
                        && $row['invoice_no'] === $sale->invoice_no
                        && $row['sold_on'] === '15/12/2026'
                        && $row['total'] === '500.00'
                        && $row['outstanding'] === '500.00'
                        && $row['is_cancelled'] === false
                        && $row['status_label'] === __('admin.enums.completed')
                        && $row['show_url'] === route('sales.show', $sale);
                })
                ->missing('sales.0.items')
                ->missing('sales.0.customer')
                ->missing('sales.0.created_by')
                ->has('ledger_entries', 1)
                ->where('ledger_entries.0', function ($row): bool {
                    $row = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($row);
                    sort($keys);

                    return $keys === [
                        'balance_after',
                        'created_by_name',
                        'credit',
                        'debit',
                        'entry_date',
                        'entry_type',
                        'entry_type_label',
                        'id',
                        'note',
                    ]
                        && $row['entry_type'] === 'sale'
                        && $row['entry_type_label'] === __('admin.enums.sale')
                        && $row['debit'] === '500.00'
                        && $row['credit'] === '0.00'
                        && $row['balance_after'] === '500.00'
                        && ! array_key_exists('creator', $row);
                })
                ->has('vouchers', 1)
                ->where('vouchers.0', function ($row) use ($voucher): bool {
                    $row = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($row);
                    sort($keys);

                    return $keys === [
                        'amount',
                        'balance',
                        'code',
                        'expires_on',
                        'id',
                        'is_active',
                        'issued_on',
                        'show_url',
                        'source',
                        'source_label',
                        'status',
                        'status_label',
                    ]
                        && $row['id'] === $voucher->id
                        && $row['code'] === $voucher->code
                        && $row['amount'] === '300.00'
                        && $row['balance'] === '300.00'
                        && $row['issued_on'] === '16/12/2026'
                        && $row['is_active'] === true
                        && $row['status'] === 'active'
                        && $row['status_label'] === __('admin.enums.active')
                        && $row['source'] === 'manual'
                        && $row['source_label'] === __('admin.enums.manual')
                        && $row['show_url'] === route('vouchers.show', $voucher);
                })
                ->missing('vouchers.0.customer')
                ->where('portal.account', function ($account): bool {
                    $account = is_array($account) ? $account : $account->toArray();
                    $keys = array_keys($account);
                    sort($keys);

                    return $keys === ['is_active', 'last_login_at', 'phone']
                        && $account['phone'] === '01712345678'
                        && $account['is_active'] === true
                        && $account['last_login_at'] === '16/12/2026 10:30';
                })
                ->missing('portal.account.password')
                ->missing('portal.account.remember_token')
                ->missing('portal.account.customer_id')
                ->where('options.payment_methods', [
                    'cash' => __('admin.enums.cash'),
                    'bkash' => __('admin.enums.bkash'),
                    'nagad' => __('admin.enums.nagad'),
                    'bank' => __('admin.enums.bank'),
                ])
                ->missing('options.payment_methods.voucher')
                ->where('can.manage', true)
                ->where('can.manage_portal_account', true)
                ->where('can.collect_due', true)
                ->where('can.issue_voucher', true)
                ->where('can.adjust_ledger', true)
                ->where('can.view_vouchers', true)
                ->where('urls.index', route('customers.index'))
                ->where('urls.edit', route('customers.edit', $customer))
                ->where('urls.issue_voucher', route('vouchers.create', ['customer_id' => $customer->id]))
                ->where('urls.portal_store', route('customers.portal-account.store', $customer))
                ->where('urls.portal_reset', route('customers.portal-account.reset', $customer))
                ->where('urls.collect_due', route('customers.collect-due', $customer))
                ->where('urls.adjust_ledger', route('customers.ledger-adjustments.store', $customer))
                ->where('labels.credit_limit', __('admin.customers.fields.credit_limit'))
                ->where('labels.due_collection', __('admin.customers.due_collection'))
                ->where('labels.ledger_adjustment', __('admin.customers.ledger_adjustment'))
                ->where('labels.portal_title', __('admin.customers.portal.title'))
                ->where('labels.new_voucher', __('admin.vouchers.new'))
                ->missing('customerModel')
                ->missing('portalAccount')
                ->missing('paymentMethodOptions')
                ->missing('currentDue')
            );
    }

    public function test_show_visibility_for_manager_cashier_and_empty_customer(): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');
        $cashier = $this->userWithRole('cashier');
        $worker = $this->userWithRole('worker');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Rahman Poultry House',
        ]);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();
        $sale = Sale::query()->firstOrFail();
        $voucher = app(VoucherService::class)->issue($customer, '300.00', '2026-12-16', VoucherSource::Manual);

        $this->actingAs($manager)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertDontSee('5000.00')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('can.manage', true)
                ->where('can.manage_portal_account', true)
                ->where('can.collect_due', true)
                ->where('can.issue_voucher', true)
                ->where('can.adjust_ledger', false)
                ->where('can.view_vouchers', true)
                ->missing('customer.credit_limit')
                ->missing('labels.credit_limit')
                ->missing('labels.ledger_adjustment')
                ->missing('urls.adjust_ledger')
                ->has('portal')
                ->where('portal.account', null)
                ->has('options.payment_methods')
                ->where('sales.0.show_url', route('sales.show', $sale))
                ->where('vouchers.0.show_url', route('vouchers.show', $voucher))
            );

        $this->actingAs($cashier)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertDontSee('5000.00')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('can.manage', true)
                ->where('can.manage_portal_account', false)
                ->where('can.collect_due', true)
                ->where('can.issue_voucher', false)
                ->where('can.adjust_ledger', false)
                ->where('can.view_vouchers', false)
                ->missing('customer.credit_limit')
                ->missing('labels.credit_limit')
                ->missing('labels.portal_title')
                ->missing('labels.ledger_adjustment')
                ->missing('labels.new_voucher')
                ->missing('portal')
                ->missing('urls.adjust_ledger')
                ->missing('urls.portal_store')
                ->missing('urls.issue_voucher')
                ->has('options.payment_methods')
                ->where('sales.0.show_url', route('sales.show', $sale))
                ->missing('vouchers.0.show_url')
            );

        $empty = Customer::factory()->create(['name' => 'Empty Customer']);

        $this->actingAs($owner)->get(route('customers.show', $empty))
            ->assertOk()
            ->assertSee('Empty Customer')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('summary.current_due', '0.00')
                ->where('summary.voucher_balance', '0.00')
                ->where('sales', [])
                ->where('ledger_entries', [])
                ->where('vouchers', [])
                ->where('portal.account', null)
                ->where('can.collect_due', false)
                ->where('can.adjust_ledger', true)
                ->missing('urls.collect_due')
                ->missing('options')
                ->missing('labels.due_collection')
                ->where('labels.empty_sales', __('admin.customers.empty_sales'))
                ->where('labels.empty_ledger', __('admin.customers.empty_ledger'))
                ->where('labels.empty_vouchers', __('admin.customers.empty_vouchers'))
            );

        $this->actingAs($worker)->get(route('customers.show', $customer))->assertForbidden();
        $this->actingAs($owner)->get(route('customers.show', 999999))->assertNotFound();

        auth()->logout();
        $this->get(route('customers.show', $customer))->assertRedirect(route('login'));
    }

    public function test_create_and_edit_props_for_owner_and_cashier(): void
    {
        $owner = $this->userWithRole('owner');
        $cashier = $this->userWithRole('cashier');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Rahim Traders',
            'phone' => '01712345678',
            'address' => 'Savar',
            'notes' => 'Weekly',
        ]);

        $this->actingAs($owner)->get(route('customers.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Create')
                ->where('title', __('admin.customers.create_title'))
                ->where('record', [
                    'id' => null,
                    'name' => '',
                    'phone' => '',
                    'address' => '',
                    'notes' => '',
                    'is_active' => true,
                    'credit_limit' => '0.00',
                ])
                ->where('canSetCreditLimit', true)
                ->where('urls.store', route('customers.store'))
                ->where('urls.update', null)
                ->where('urls.index', route('customers.index'))
                ->where('labels.credit_limit', __('admin.customers.fields.credit_limit'))
                ->where('labels.credit_limit_hint', __('admin.customers.fields.credit_limit_hint'))
                ->missing('customer')
            );

        $this->actingAs($owner)->get(route('customers.edit', $customer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Edit')
                ->where('title', __('admin.customers.edit_title'))
                ->where('record.id', $customer->id)
                ->where('record.name', 'Rahim Traders')
                ->where('record.phone', '01712345678')
                ->where('record.credit_limit', '5000.00')
                ->where('canSetCreditLimit', true)
                ->where('urls.store', null)
                ->where('urls.update', route('customers.update', $customer))
                ->where('urls.index', route('customers.index'))
            );

        foreach ([route('customers.create'), route('customers.edit', $customer)] as $url) {
            $this->actingAs($cashier)->get($url)
                ->assertOk()
                ->assertDontSee('5000.00')
                ->assertDontSee('credit_limit')
                ->assertInertia(fn (Assert $page) => $page
                    ->where('canSetCreditLimit', false)
                    ->missing('record.credit_limit')
                    ->missing('labels.credit_limit')
                    ->missing('labels.credit_limit_hint')
                );
        }

        $worker = $this->userWithRole('worker');
        $this->actingAs($worker)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($worker)->get(route('customers.edit', $customer))->assertForbidden();

        auth()->logout();
        $this->get(route('customers.create'))->assertRedirect(route('login'));
        $this->get(route('customers.edit', $customer))->assertRedirect(route('login'));
    }

    public function test_customer_create_update_validation_errors_and_delete_blocked(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from(route('customers.create'))
            ->post(route('customers.store'), [
                'name' => '',
                'phone' => 'bad',
                'credit_limit' => '-5',
                'is_active' => 'maybe',
            ])
            ->assertRedirect(route('customers.create'));

        $this->actingAs($owner)->get(route('customers.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Create')
                ->has('errors.name')
                ->has('errors.phone')
                ->has('errors.credit_limit')
                ->has('errors.is_active')
            );

        $this->actingAs($owner)->post(route('customers.store'), [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address' => 'Savar, Dhaka',
            'credit_limit' => '5000',
            'notes' => 'Weekly buyer',
            'is_active' => '1',
        ])->assertRedirect(route('customers.index'))
            ->assertSessionHas('status');

        $customer = Customer::query()->where('name', 'Rahim Uddin')->firstOrFail();
        $this->assertSame('5000.00', $customer->credit_limit);

        $this->actingAs($owner)
            ->from(route('customers.edit', $customer))
            ->put(route('customers.update', $customer), [
                'name' => '',
                'phone' => 'bad',
                'credit_limit' => '-5',
                'is_active' => 'maybe',
            ])
            ->assertRedirect(route('customers.edit', $customer));

        $this->actingAs($owner)->get(route('customers.edit', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Edit')
                ->has('errors.name')
                ->has('errors.phone')
                ->has('errors.credit_limit')
                ->has('errors.is_active')
            );

        $this->actingAs($owner)->put(route('customers.update', $customer), [
            'name' => 'Rahim Traders',
            'phone' => '01712345678',
            'address' => 'Savar',
            'credit_limit' => '7500.50',
            'notes' => 'Updated',
            'is_active' => '1',
        ])->assertRedirect(route('customers.index'));

        $customer->refresh();
        $this->assertSame('Rahim Traders', $customer->name);
        $this->assertSame('7500.50', $customer->credit_limit);

        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();

        $this->actingAs($owner)
            ->from(route('customers.index'))
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('error', __('admin.messages.record_delete_blocked'));
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);

        $unused = Customer::factory()->create(['name' => 'Unused Customer']);

        $this->actingAs($owner)
            ->delete(route('customers.destroy', $unused))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status', __('admin.messages.record_deleted'));
        $this->assertDatabaseMissing('customers', ['id' => $unused->id]);
    }

    public function test_portal_account_create_and_reset_flows_and_validation_errors(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create([
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
        ]);

        $this->actingAs($owner)
            ->from(route('customers.show', $customer))
            ->post(route('customers.portal-account.store', $customer), [
                'phone' => '',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->has('errors.phone')
                ->has('errors.password')
            );

        $this->actingAs($owner)->post(route('customers.portal-account.store', $customer), [
            'phone' => '01712345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('status');

        $account = CustomerAccount::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('01712345678', $account->phone);
        $this->assertTrue(Hash::check('secret123', $account->password));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('portal.account.phone', '01712345678')
                ->where('portal.account.is_active', true)
                ->missing('portal.account.password')
                ->missing('portal.account.remember_token')
                ->where('labels.portal_reset', __('admin.customers.portal.reset'))
                ->where('urls.portal_reset', route('customers.portal-account.reset', $customer))
            );

        $this->actingAs($owner)
            ->from(route('customers.show', $customer))
            ->post(route('customers.portal-account.store', $customer), [
                'phone' => '01712345679',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->has('errors.account')
            );

        $this->actingAs($owner)
            ->from(route('customers.show', $customer))
            ->post(route('customers.portal-account.reset', $customer), [
                'password' => 'newsecret123',
                'password_confirmation' => 'different123',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->has('errors.password')
            );

        $this->actingAs($owner)->post(route('customers.portal-account.reset', $customer), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('newsecret123', $account->fresh()->password));
    }

    public function test_collect_due_and_ledger_adjustment_flows_and_validation_errors(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create(['name' => 'Rahim Traders']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();

        $this->actingAs($owner)
            ->from(route('customers.show', $customer))
            ->post(route('customers.collect-due', $customer), [
                'amount' => '600.00',
                'method' => 'cash',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->has('errors.amount')
            );

        $this->actingAs($owner)
            ->from(route('customers.show', $customer))
            ->post(route('customers.collect-due', $customer), [
                'amount' => '200.00',
                'method' => 'voucher',
                'paid_on' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->has('errors.method')
                ->has('errors.paid_on')
            );

        $this->actingAs($owner)->post(route('customers.collect-due', $customer), [
            'amount' => '200.00',
            'method' => 'cash',
            'paid_on' => now()->toDateString(),
            'reference' => 'REC-1',
        ])->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('status');

        $this->assertSame('300.00', app(CustomerLedgerService::class)->currentDue($customer));
        $this->assertSame(1, CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->where('entry_type', 'payment')
            ->count());

        $this->actingAs($owner)
            ->from(route('customers.show', $customer))
            ->post(route('customers.ledger-adjustments.store', $customer), [
                'direction' => 'sideways',
                'amount' => '0',
                'entry_date' => now()->addDay()->toDateString(),
                'note' => 'x',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->has('errors.direction')
                ->has('errors.amount')
                ->has('errors.entry_date')
                ->has('errors.note')
            );

        $this->actingAs($owner)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '50.00',
            'entry_date' => now()->toDateString(),
            'note' => 'Opening adjustment',
        ])->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('status');

        $this->assertSame('350.00', app(CustomerLedgerService::class)->currentDue($customer));
        $this->assertSame(1, CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->where('entry_type', 'adjustment')
            ->count());

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Opening adjustment')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('summary.current_due', '350.00')
                ->has('ledger_entries', 3)
                ->where('ledger_entries', function ($rows) use ($owner): bool {
                    $rows = collect($rows)->map(fn ($row): array => is_array($row) ? $row : $row->toArray());
                    $adjustment = $rows->firstWhere('entry_type', 'adjustment');

                    return $adjustment !== null
                        && $adjustment['entry_type_label'] === __('admin.enums.adjustment')
                        && $adjustment['debit'] === '50.00'
                        && $adjustment['balance_after'] === '350.00'
                        && $adjustment['note'] === 'Opening adjustment'
                        && $adjustment['created_by_name'] === $owner->name;
                })
            );
    }
}
