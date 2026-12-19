<?php

namespace Tests\Feature\M8;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class M8AuthorizationTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_guest_is_redirected_from_m8_pages_and_actions(): void
    {
        $owner = $this->userWithRole('owner');
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');
        $customer = Customer::factory()->create();
        $sale = $this->createSale($owner, $egg, '10', '10.00', $customer, [
            $this->salePaymentPayload('cash', '100.00'),
        ]);
        $voucher = $this->issueVoucher($customer, '100.00');

        auth()->logout();

        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->get(route('customers.show', $customer))->assertRedirect(route('login'));
        $this->get(route('sales.returns.create', $sale))->assertRedirect(route('login'));
        $this->get(route('vouchers.index'))->assertRedirect(route('login'));
        $this->get(route('vouchers.create'))->assertRedirect(route('login'));
        $this->get(route('vouchers.show', $voucher))->assertRedirect(route('login'));

        $this->post(route('customers.collect-due', $customer), [])->assertRedirect(route('login'));
        $this->post(route('customers.ledger-adjustments.store', $customer), [])->assertRedirect(route('login'));
        $this->post(route('sales.cancel', $sale), [])->assertRedirect(route('login'));
        $this->post(route('sales.returns.store', $sale), [])->assertRedirect(route('login'));
        $this->post(route('vouchers.store'), [])->assertRedirect(route('login'));
        $this->post(route('vouchers.cancel', $voucher), [])->assertRedirect(route('login'));
    }

    public function test_worker_cannot_access_m8_pages_or_actions(): void
    {
        $owner = $this->userWithRole('owner');
        $worker = $this->userWithRole('worker');
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');
        $customer = Customer::factory()->create();
        $sale = $this->createSale($owner, $egg, '10', '10.00', $customer, [
            $this->salePaymentPayload('cash', '100.00'),
        ]);
        $voucher = $this->issueVoucher($customer, '100.00');

        $this->actingAs($worker)->get(route('customers.show', $customer))->assertForbidden();
        $this->actingAs($worker)->get(route('vouchers.index'))->assertForbidden();
        $this->actingAs($worker)->get(route('vouchers.create'))->assertForbidden();
        $this->actingAs($worker)->get(route('vouchers.show', $voucher))->assertForbidden();
        $this->actingAs($worker)->get(route('sales.returns.create', $sale))->assertForbidden();

        $this->actingAs($worker)->post(route('customers.collect-due', $customer), [
            'amount' => '10.00',
            'method' => 'cash',
        ])->assertForbidden();
        $this->actingAs($worker)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '10.00',
            'entry_date' => '2026-12-16',
            'note' => 'Nope',
        ])->assertForbidden();
        $this->actingAs($worker)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Nope',
        ])->assertForbidden();
        $this->actingAs($worker)->post(route('sales.returns.store', $sale), [])->assertForbidden();
        $this->actingAs($worker)->post(route('vouchers.store'), [])->assertForbidden();
        $this->actingAs($worker)->post(route('vouchers.cancel', $voucher))->assertForbidden();

        $this->assertSame(0, SaleReturn::query()->count());
        $this->assertSame('completed', $sale->fresh()->status->value);
        $this->assertSame('active', $voucher->fresh()->status->value);
    }

    public function test_cashier_can_collect_due_and_redeem_vouchers_but_not_issue_cancel_or_return(): void
    {
        $owner = $this->userWithRole('owner');
        $cashier = $this->userWithRole('cashier');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '200', '2026-12-01');
        $voucher = $this->issueVoucher($customer, '500.00');

        $creditSale = $this->createSale($owner, $egg, '50', '10.00', $customer);

        $this->actingAs($cashier)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('500.00');

        $this->actingAs($cashier)->post(route('customers.collect-due', $customer), [
            'amount' => '200.00',
            'method' => 'cash',
            'paid_on' => '2026-12-16',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertSame('300.00', app(CustomerLedgerService::class)->currentDue($customer));

        $this->actingAs($cashier)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '30', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
                'payments' => [[
                    'method' => 'voucher',
                    'amount' => '300.00',
                    'voucher_code' => $voucher->code,
                ]],
            ],
        ))->assertRedirect();

        $voucherSale = Sale::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('300.00', $voucherSale->total);
        $this->assertSame('200.00', app(VoucherService::class)->balance($voucher->fresh()));
        $this->assertSame(1, VoucherRedemption::query()->count());

        $this->actingAs($cashier)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '10.00',
            'entry_date' => '2026-12-16',
            'note' => 'Nope',
        ])->assertForbidden();

        $this->actingAs($cashier)->get(route('vouchers.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('vouchers.create'))->assertForbidden();
        $this->actingAs($cashier)->get(route('vouchers.show', $voucher))->assertForbidden();
        $this->actingAs($cashier)->post(route('vouchers.store'), [
            'customer_id' => $customer->id,
            'amount' => '100.00',
            'issued_on' => '2026-12-16',
        ])->assertForbidden();
        $this->actingAs($cashier)->post(route('vouchers.cancel', $voucher))->assertForbidden();

        $this->actingAs($cashier)->get(route('sales.returns.create', $creditSale))->assertForbidden();
        $this->actingAs($cashier)->post(route('sales.returns.store', $creditSale), [])->assertForbidden();
        $this->actingAs($cashier)->post(route('sales.cancel', $creditSale), [
            'cancel_reason' => 'Nope',
        ])->assertForbidden();

        $this->actingAs($cashier)->get(route('sales.show', $creditSale))
            ->assertOk()
            ->assertDontSee(__('admin.sales.return_action'));

        $this->assertSame(1, Voucher::query()->count());
        $this->assertSame('completed', $creditSale->fresh()->status->value);
        $this->assertSame(0, SaleReturn::query()->count());
        $this->assertSame(0, CustomerLedger::query()->where('entry_type', 'adjustment')->count());
    }

    public function test_manager_can_issue_cancel_vouchers_cancel_sales_and_record_returns_but_not_adjust_ledger(): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create(['notes' => null]);
        $customer->update(['credit_limit' => '4321.99']);
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '200', '2026-12-01');

        $sale = $this->createSale($owner, $egg, '100', '10.00', $customer, [
            $this->salePaymentPayload('cash', '1000.00'),
        ]);

        $this->actingAs($manager)->get(route('vouchers.index'))->assertOk();
        $this->actingAs($manager)->get(route('vouchers.create'))->assertOk();

        $this->actingAs($manager)->post(route('vouchers.store'), [
            'customer_id' => $customer->id,
            'amount' => '250.00',
            'issued_on' => '2026-12-16',
        ])->assertRedirect();

        $voucher = Voucher::query()->firstOrFail();

        $this->actingAs($manager)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertDontSee('4321.99')
            ->assertSee($voucher->code);

        $this->actingAs($manager)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '10.00',
            'entry_date' => '2026-12-16',
            'note' => 'Nope',
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('vouchers.cancel', $voucher))
            ->assertRedirect(route('vouchers.show', $voucher));
        $this->assertSame('cancelled', $voucher->fresh()->status->value);

        $item = $sale->items()->firstOrFail();

        $this->actingAs($manager)->get(route('sales.returns.create', $sale))->assertOk();
        $this->actingAs($manager)->post(route('sales.returns.store', $sale), [
            'returned_on' => '2026-12-16',
            'reason' => 'Manager return',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '10',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame(1, SaleReturn::query()->count());

        $this->actingAs($manager)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Manager cancelled',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame('cancelled', $sale->fresh()->status->value);
        $this->assertSame(0, CustomerLedger::query()->where('entry_type', 'adjustment')->count());
    }

    public function test_owner_access_validation_422_and_unknown_records_404(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '200', '2026-12-01');

        $sale = $this->createSale($owner, $egg, '50', '10.00', $customer);
        $voucher = $this->issueVoucher($customer, '100.00');

        $this->actingAs($owner)->get(route('customers.show', $customer))->assertOk();
        $this->actingAs($owner)->get(route('vouchers.index'))->assertOk();
        $this->actingAs($owner)->get(route('vouchers.create'))->assertOk();
        $this->actingAs($owner)->get(route('vouchers.show', $voucher))->assertOk();
        $this->actingAs($owner)->get(route('sales.show', $sale))->assertOk();
        $this->actingAs($owner)->get(route('sales.returns.create', $sale))->assertOk();

        $this->actingAs($owner)->postJson(route('vouchers.store'), [
            'customer_id' => 999999,
            'amount' => '0',
            'issued_on' => 'not-a-date',
        ])->assertStatus(422);

        $this->actingAs($owner)->postJson(route('sales.cancel', $sale), [
            'cancel_reason' => '',
        ])->assertStatus(422);

        $this->actingAs($owner)->postJson(route('sales.returns.store', $sale), [
            'returned_on' => now()->addDay()->toDateString(),
            'reason' => '',
            'refund_method' => 'bogus',
            'items' => [],
        ])->assertStatus(422);

        $this->actingAs($owner)->postJson(route('customers.collect-due', $customer), [
            'amount' => '0',
            'method' => 'voucher',
        ])->assertStatus(422);

        $this->actingAs($owner)->postJson(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'sideways',
            'amount' => '-1',
            'entry_date' => 'not-a-date',
            'note' => '',
        ])->assertStatus(422);

        $this->assertSame(0, Payment::query()->where('type', 'due_collection')->count());
        $this->assertSame(0, SaleReturn::query()->count());
        $this->assertSame('completed', $sale->fresh()->status->value);

        $this->actingAs($owner)->get(route('vouchers.show', 999999))->assertNotFound();
        $this->actingAs($owner)->get(route('sales.show', 999999))->assertNotFound();
        $this->actingAs($owner)->get(route('sales.returns.create', 999999))->assertNotFound();
        $this->actingAs($owner)->post(route('vouchers.cancel', 999999))->assertNotFound();
        $this->actingAs($owner)->post(route('sales.cancel', 999999), [
            'cancel_reason' => 'Unknown sale',
        ])->assertNotFound();
    }

    private function createSale(
        User $user,
        Product $product,
        string $quantity,
        string $price,
        ?Customer $customer = null,
        array $payments = [],
        string $soldOn = '2026-12-15',
    ): Sale {
        $overrides = [
            'sold_on' => $soldOn,
            'payments' => $payments,
        ];

        if ($customer !== null) {
            $overrides['customer_id'] = $customer->id;
        }

        $this->actingAs($user)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($product, 'piece', $quantity, $price)],
            $overrides,
        ))->assertRedirect();

        return Sale::query()->with('items')->orderByDesc('id')->firstOrFail();
    }

    private function issueVoucher(Customer $customer, string $amount): Voucher
    {
        $voucher = app(VoucherService::class)->issue(
            $customer,
            $amount,
            '2026-12-15',
            VoucherSource::Manual,
        );

        return $voucher;
    }
}
