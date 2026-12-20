<?php

namespace Tests\Feature\M8;

use App\Enums\BaseUnit;
use App\Enums\LedgerEntryType;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class CustomerLedgerTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_current_due_reads_the_latest_indexed_balance_snapshot(): void
    {
        $customer = Customer::factory()->create();
        $ledger = app(CustomerLedgerService::class);
        $ledger->debit($customer, LedgerEntryType::Adjustment, '2026-12-15', '125.00');
        $ledger->credit($customer, LedgerEntryType::Adjustment, '2026-12-15', '25.00');

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            if (str_contains(strtolower($query->sql), 'customer_ledger')) {
                $queries[] = strtolower($query->sql);
            }
        });

        $this->assertSame('100.00', $ledger->currentDue($customer));
        $this->assertCount(1, $queries);
        $this->assertStringContainsString('balance_after', $queries[0]);
        $this->assertStringNotContainsString('debit', $queries[0]);
        $this->assertStringNotContainsString('credit', $queries[0]);
        $this->assertStringContainsString('order by', $queries[0]);
        $this->assertStringContainsString('desc', $queries[0]);
        $this->assertStringContainsString('limit 1', $queries[0]);
    }

    public function test_ledger_balance_equals_the_sum_of_all_entry_types(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('10000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '1000', '2026-12-01');

        // Sale 1: 500.00, paid 200.00 -> due 300.00.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [$this->salePaymentPayload('cash', '200.00')],
            ],
        ))->assertRedirect();

        $sale1 = Sale::query()->orderBy('id')->firstOrFail();

        // Sale 2: 1000.00 unpaid -> due 1000.00 (total due 1300.00).
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '100', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
            ],
        ))->assertRedirect();

        $sale2 = Sale::query()->orderByDesc('id')->firstOrFail();
        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('1300.00', $ledger->currentDue($customer));

        // Collect 800.00: 300.00 to sale 1 and 500.00 to sale 2.
        $this->actingAs($owner)->post(route('customers.collect-due', $customer), [
            'amount' => '800.00',
            'method' => 'cash',
            'paid_on' => '2026-12-16',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertSame('500.00', $ledger->currentDue($customer));
        $this->assertSame('0.00', $ledger->saleOutstanding($sale1->fresh()));
        $this->assertSame('500.00', $ledger->saleOutstanding($sale2->fresh()));

        // Return 20 of 100 units from sale 2 adjusted against due: 200.00 credit.
        $sale2Item = $sale2->items()->firstOrFail();
        $this->actingAs($owner)->post(route('sales.returns.store', $sale2), [
            'returned_on' => '2026-12-16',
            'reason' => 'Damaged eggs',
            'refund_method' => 'adjust_due',
            'items' => [[
                'sale_item_id' => $sale2Item->id,
                'base_qty' => '20',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale2));

        $this->assertSame('300.00', $ledger->currentDue($customer));
        $this->assertSame('300.00', $ledger->saleOutstanding($sale2->fresh()));

        // Manual debit adjustment by the owner: 150.00.
        $this->actingAs($owner)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '150.00',
            'entry_date' => '2026-12-16',
            'note' => 'Transport charge',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertSame('450.00', $ledger->currentDue($customer));

        // Cancel sale 2: credits the remaining 300.00 outstanding on that invoice.
        $this->actingAs($owner)->post(route('sales.cancel', $sale2), [
            'cancel_reason' => 'Wrong invoice',
        ])->assertRedirect(route('sales.show', $sale2));

        $this->assertSame('150.00', $ledger->currentDue($customer));

        $entries = CustomerLedger::query()
            ->where('customer_id', $customer->id)
            ->orderBy('id')
            ->get();

        $running = '0.00';

        foreach ($entries as $entry) {
            $running = bcadd($running, (string) $entry->debit, 2);
            $running = bcsub($running, (string) $entry->credit, 2);
            $this->assertSame($running, (string) $entry->balance_after);
        }

        $this->assertSame($running, $ledger->currentDue($customer));
        $this->assertSame('150.00', $running);

        $types = $entries->map(fn (CustomerLedger $entry): string => $entry->entry_type->value)->all();
        $this->assertContains('sale', $types);
        $this->assertContains('payment', $types);
        $this->assertContains('return_adjustment', $types);
        $this->assertContains('cancellation', $types);
        $this->assertContains('adjustment', $types);
    }

    public function test_due_collection_auto_allocates_to_the_oldest_invoices_first(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('10000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '1000', '2026-12-01');
        $ledger = app(CustomerLedgerService::class);

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-10',
            ],
        ))->assertRedirect();

        $older = Sale::query()->orderBy('id')->firstOrFail();

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '70', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-12',
            ],
        ))->assertRedirect();

        $newer = Sale::query()->orderByDesc('id')->firstOrFail();

        $this->actingAs($owner)->post(route('customers.collect-due', $customer), [
            'amount' => '800.00',
            'method' => 'cash',
            'paid_on' => '2026-12-16',
            'reference' => 'RCV-1',
        ])->assertRedirect(route('customers.show', $customer));

        $payments = Payment::query()->where('customer_id', $customer->id)->orderBy('id')->get();
        $this->assertCount(2, $payments);

        $this->assertSame($older->id, $payments[0]->sale_id);
        $this->assertSame('500.00', $payments[0]->amount);
        $this->assertSame('due_collection', $payments[0]->type->value);
        $this->assertSame('cash', $payments[0]->method->value);
        $this->assertSame('RCV-1', $payments[0]->reference);
        $this->assertSame('2026-12-16', $payments[0]->paid_on?->toDateString());

        $this->assertSame($newer->id, $payments[1]->sale_id);
        $this->assertSame('300.00', $payments[1]->amount);
        $this->assertSame('due_collection', $payments[1]->type->value);

        $this->assertSame('0.00', $ledger->saleOutstanding($older->fresh()));
        $this->assertSame('400.00', $ledger->saleOutstanding($newer->fresh()));
        $this->assertSame('400.00', $ledger->currentDue($customer));

        $this->actingAs($owner)->post(route('customers.collect-due', $customer), [
            'amount' => '400.00',
            'method' => 'bkash',
            'paid_on' => '2026-12-16',
        ])->assertRedirect();

        $this->assertSame('0.00', $ledger->currentDue($customer));
        $this->assertSame('0.00', $ledger->saleOutstanding($newer->fresh()));
        $this->assertSame(3, Payment::query()->where('customer_id', $customer->id)->count());
    }

    public function test_manual_debit_collection_creates_an_unallocated_payment_and_rejects_above_due(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('5000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '100', '2026-12-01');
        $ledger = app(CustomerLedgerService::class);

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
            ],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();

        $this->actingAs($owner)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '100.00',
            'entry_date' => '2026-12-16',
            'note' => 'Extra charge',
        ])->assertRedirect(route('customers.show', $customer));

        $this->assertSame('600.00', $ledger->currentDue($customer));
        $this->assertSame('500.00', $ledger->saleOutstanding($sale));

        $this->actingAs($owner)->post(route('customers.collect-due', $customer), [
            'amount' => '650.00',
            'method' => 'cash',
            'paid_on' => '2026-12-16',
        ])->assertSessionHasErrors('amount');

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame('600.00', $ledger->currentDue($customer));

        $this->actingAs($owner)->post(route('customers.collect-due', $customer), [
            'amount' => '600.00',
            'method' => 'bkash',
            'paid_on' => '2026-12-16',
            'reference' => 'ADJ',
        ])->assertRedirect(route('customers.show', $customer));

        $payments = Payment::query()->orderBy('id')->get();
        $this->assertCount(2, $payments);

        $this->assertSame($sale->id, $payments[0]->sale_id);
        $this->assertSame('500.00', $payments[0]->amount);
        $this->assertNull($payments[1]->sale_id);
        $this->assertSame('100.00', $payments[1]->amount);
        $this->assertSame('due_collection', $payments[1]->type->value);

        $this->assertSame('0.00', $ledger->currentDue($customer));
        $this->assertSame('0.00', $ledger->saleOutstanding($sale));
    }

    public function test_manual_adjustment_is_owner_only_and_audited(): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');
        $cashier = $this->userWithRole('cashier');
        $worker = $this->userWithRole('worker');
        $customer = Customer::factory()->create();

        foreach ([$manager, $cashier, $worker] as $user) {
            $this->actingAs($user)->post(route('customers.ledger-adjustments.store', $customer), [
                'direction' => 'debit',
                'amount' => '250.00',
                'entry_date' => '2026-12-16',
                'note' => 'Not allowed',
            ])->assertForbidden();
        }

        $this->assertSame(0, CustomerLedger::query()->count());

        $this->actingAs($owner)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '250.00',
            'entry_date' => '2026-12-16',
            'note' => 'Opening balance',
        ])->assertRedirect(route('customers.show', $customer));

        $entry = CustomerLedger::query()->firstOrFail();
        $this->assertSame('adjustment', $entry->entry_type->value);
        $this->assertSame('250.00', $entry->debit);
        $this->assertSame('0.00', $entry->credit);
        $this->assertSame('250.00', $entry->balance_after);
        $this->assertSame('Opening balance', $entry->note);
        $this->assertSame($owner->id, $entry->created_by);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'customer_ledger.adjusted',
            'subject_type' => $entry->getMorphClass(),
            'subject_id' => $entry->id,
        ]);

        $this->actingAs($owner)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'credit',
            'amount' => '100.00',
            'entry_date' => '2026-12-16',
            'note' => 'Discount',
        ])->assertRedirect();

        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('150.00', $ledger->currentDue($customer));

        $this->actingAs($owner)->postJson(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'sideways',
            'amount' => '-5',
            'entry_date' => 'not-a-date',
            'note' => '',
        ])->assertStatus(422);
    }

    public function test_credit_limit_reads_the_customer_ledger_due(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->withCreditLimit('1000.00')->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, LivestockUnit::factory()->create(), '1000', '2026-12-01');

        $this->actingAs($owner)->post(route('customers.ledger-adjustments.store', $customer), [
            'direction' => 'debit',
            'amount' => '600.00',
            'entry_date' => '2026-12-15',
            'note' => 'Opening balance',
        ])->assertRedirect();

        // 600 existing + 500 due = 1100 > 1000 limit.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
            ],
        ))->assertSessionHasErrors('payments');

        $this->assertSame(0, Sale::query()->count());

        // 600 existing + 400 due = 1000 <= 1000 limit.
        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '40', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
            ],
        ))->assertRedirect();

        $this->assertSame(1, Sale::query()->count());
        $this->assertSame('1000.00', app(CustomerLedgerService::class)->currentDue($customer));
    }

    public function test_customer_show_page_renders_invoices_ledger_vouchers_and_collect_due(): void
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

        $sale = Sale::query()->firstOrFail();
        $voucher = app(VoucherService::class)->issue($customer, '300.00', '2026-12-16', VoucherSource::Manual);

        $this->actingAs($owner)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Rahim Traders')
            ->assertSee($sale->invoice_no)
            ->assertSee('500.00')
            ->assertSee($voucher->code)
            ->assertSee('300.00')
            ->assertSee(__('admin.customers.due_collection'))
            ->assertSee(__('admin.customers.ledger'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('urls.collect_due', route('customers.collect-due', $customer))
                ->where('urls.adjust_ledger', route('customers.ledger-adjustments.store', $customer))
                ->where('summary.current_due', '500.00')
                ->where('summary.voucher_balance', '300.00')
                ->has('sales', 1)
                ->has('ledger_entries', 1)
                ->has('vouchers', 1)
                ->missing('customerLedger')
                ->missing('paymentMethodOptions'));

        $empty = Customer::factory()->create(['name' => 'Empty Customer']);

        $this->actingAs($owner)->get(route('customers.show', $empty))
            ->assertOk()
            ->assertSee('Empty Customer')
            ->assertSee(__('admin.customers.empty_sales'))
            ->assertSee(__('admin.customers.empty_ledger'))
            ->assertSee(__('admin.customers.empty_vouchers'));
    }
}
