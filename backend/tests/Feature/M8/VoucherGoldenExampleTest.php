<?php

namespace Tests\Feature\M8;

use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class VoucherGoldenExampleTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    public function test_g3_full_redemption_clears_the_voucher_balance(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', \App\Enums\ProductKind::Egg, \App\Enums\BaseUnit::Piece, null, '10.00');
        $this->lot($egg, $unit, '200', '2026-12-01');
        $voucher = $this->issueVoucher($customer, '500.00');

        $response = $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '80', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
                'payments' => [
                    [
                        'method' => 'voucher',
                        'amount' => '500.00',
                        'voucher_code' => $voucher->code,
                    ],
                    $this->salePaymentPayload('cash', '300.00'),
                ],
            ],
        ));

        $sale = Sale::query()->firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));

        $this->assertSame('800.00', $sale->total);
        $this->assertSame('800.00', $sale->paid_total);
        $this->assertSame('0.00', $sale->due_amount);

        $voucherService = app(VoucherService::class);
        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('0.00', $voucherService->balance($voucher->fresh()));
        $this->assertSame('0.00', $ledger->saleOutstanding($sale));
        $this->assertSame('0.00', $ledger->currentDue($customer));

        $redemption = VoucherRedemption::query()->firstOrFail();
        $this->assertSame($voucher->id, $redemption->voucher_id);
        $this->assertSame($sale->id, $redemption->sale_id);
        $this->assertSame('500.00', $redemption->amount);
        $this->assertNull($redemption->reversed_at);

        $voucherPayment = Payment::query()
            ->where('method', 'voucher')
            ->firstOrFail();
        $this->assertSame('500.00', $voucherPayment->amount);
        $this->assertSame($voucher->code, $voucherPayment->reference);
        $this->assertSame($sale->id, $voucherPayment->sale_id);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'vouchers.redeemed',
            'subject_type' => $voucher->getMorphClass(),
            'subject_id' => $voucher->id,
        ]);
    }

    public function test_g3_partial_redemption_then_cancel_restores_the_voucher_balance(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', \App\Enums\ProductKind::Egg, \App\Enums\BaseUnit::Piece, null, '10.00');
        $this->lot($egg, $unit, '200', '2026-12-01');
        $voucher = $this->issueVoucher($customer, '500.00');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '30', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-15',
                'payments' => [[
                    'method' => 'voucher',
                    'amount' => '300.00',
                    'voucher_code' => $voucher->code,
                ]],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $voucherService = app(VoucherService::class);
        $this->assertSame('300.00', $sale->total);
        $this->assertSame('300.00', $sale->paid_total);
        $this->assertSame('200.00', $voucherService->balance($voucher->fresh()));

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Customer cancelled the order',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertTrue($sale->fresh()->isCancelled());
        $this->assertSame('500.00', $voucherService->balance($voucher->fresh()));

        $redemption = VoucherRedemption::query()->firstOrFail();
        $this->assertNotNull($redemption->reversed_at);

        $payment = Payment::query()->firstOrFail();
        $this->assertNotNull($payment->reversed_at);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'vouchers.redemption_reversed',
            'subject_type' => $voucher->getMorphClass(),
            'subject_id' => $voucher->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'sales.cancelled',
            'subject_type' => $sale->getMorphClass(),
            'subject_id' => $sale->id,
        ]);
    }

    public function test_voucher_redemption_validation_errors_leave_no_sale_or_redemption(): void
    {
        $owner = $this->userWithRole('owner');
        $customerA = Customer::factory()->create();
        $customerB = Customer::factory()->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', \App\Enums\ProductKind::Egg, \App\Enums\BaseUnit::Piece, null, '10.00');
        $lot = $this->lot($egg, $unit, '1000', '2026-12-01');

        $active = $this->issueVoucher($customerA, '500.00', '2026-12-10', '2026-12-31');
        $expired = $this->issueVoucher($customerA, '500.00', '2026-12-01', '2026-12-10');
        $small = $this->issueVoucher($customerA, '200.00', '2026-12-10', '2026-12-31');

        $attempt = function (array $overrides) use ($owner, $egg) {
            return $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
                [$this->saleItemPayload($egg, 'piece', '50', '10.00')],
                array_merge([
                    'sold_on' => '2026-12-16',
                    'payments' => [],
                ], $overrides),
            ));
        };

        $attempt([
            'customer_id' => $customerA->id,
            'payments' => [[
                'method' => 'voucher',
                'amount' => '300.00',
                'voucher_code' => 'ZZZZZZZZ',
            ]],
        ])->assertSessionHasErrors('payments.0.voucher_code');

        $attempt([
            'customer_id' => $customerA->id,
            'payments' => [[
                'method' => 'voucher',
                'amount' => '300.00',
                'voucher_code' => $expired->code,
            ]],
        ])->assertSessionHasErrors('payments.0.voucher_code');

        $attempt([
            'customer_id' => $customerB->id,
            'payments' => [[
                'method' => 'voucher',
                'amount' => '300.00',
                'voucher_code' => $active->code,
            ]],
        ])->assertSessionHasErrors('payments.0.voucher_code');

        $attempt([
            'customer_id' => $customerA->id,
            'payments' => [[
                'method' => 'voucher',
                'amount' => '300.00',
                'voucher_code' => $small->code,
            ]],
        ])->assertSessionHasErrors('payments.0.voucher_code');

        $attempt([
            'payments' => [[
                'method' => 'voucher',
                'amount' => '300.00',
                'voucher_code' => $active->code,
            ]],
        ])->assertSessionHasErrors('payments.0.voucher_code');

        $attempt([
            'customer_id' => $customerA->id,
            'payments' => [[
                'method' => 'voucher',
                'amount' => '300.00',
            ]],
        ])->assertSessionHasErrors('payments.0.voucher_code');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(0, VoucherRedemption::query()->count());
        $this->assertSame('1000.000', $lot->fresh()->quantity_remaining);
        $this->assertSame('500.00', app(VoucherService::class)->balance($active->fresh()));

        // A credit sale with an outstanding lower than the voucher payment is rejected by RedeemVoucher.
        $creditCustomer = Customer::factory()->withCreditLimit('5000.00')->create();
        $creditVoucher = $this->issueVoucher($creditCustomer, '500.00', '2026-12-10', '2026-12-31');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '30', '10.00')],
            [
                'customer_id' => $creditCustomer->id,
                'sold_on' => '2026-12-16',
                'payments' => [],
            ],
        ))->assertRedirect();

        $creditSale = Sale::query()->firstOrFail();
        $this->assertSame('300.00', $creditSale->total);
        $this->assertSame('300.00', app(CustomerLedgerService::class)->saleOutstanding($creditSale));

        try {
            app(RedeemVoucher::class)->handle(
                $creditVoucher,
                $creditSale,
                $creditCustomer,
                '400.00',
                '2026-12-16',
                'payments.0.voucher_code',
            );
            $this->fail('Redeeming more than the sale due must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payments.0.voucher_code', $exception->errors());
        }

        $this->assertSame(0, VoucherRedemption::query()->count());
        $this->assertSame('500.00', app(VoucherService::class)->balance($creditVoucher->fresh()));
        $this->assertSame(0, $creditSale->payments()->count());
    }

    public function test_voucher_issue_route_creates_a_manual_voucher_without_a_ledger_entry(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create(['name' => 'Voucher Buyer']);

        $this->actingAs($owner)->get(route('vouchers.index'))->assertOk();
        $this->actingAs($owner)->get(route('vouchers.create'))->assertOk();

        $this->actingAs($owner)->post(route('vouchers.store'), [
            'customer_id' => $customer->id,
            'amount' => '500',
            'issued_on' => '2026-12-16',
            'notes' => 'Goodwill voucher',
        ])->assertRedirect();

        $voucher = Voucher::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $voucher->code);
        $this->assertSame($customer->id, $voucher->customer_id);
        $this->assertSame('500.00', $voucher->amount);
        $this->assertSame('2026-12-16', $voucher->issued_on?->toDateString());
        $this->assertSame('2027-03-16', $voucher->expires_on?->toDateString());
        $this->assertSame(VoucherSource::Manual, $voucher->source);
        $this->assertSame(VoucherStatus::Active, $voucher->status);
        $this->assertNull($voucher->sale_return_id);

        $this->assertSame(0, CustomerLedger::query()->count());

        $this->assertDatabaseHas('activity_log', [
            'event' => 'vouchers.issued',
            'subject_type' => $voucher->getMorphClass(),
            'subject_id' => $voucher->id,
        ]);

        $this->actingAs($owner)->get(route('vouchers.show', $voucher))
            ->assertOk()
            ->assertSee($voucher->code)
            ->assertSee('500.00')
            ->assertSee('Voucher Buyer');

        $this->actingAs($owner)->get(route('vouchers.index'))
            ->assertOk()
            ->assertSee($voucher->code);
    }

    public function test_voucher_can_be_cancelled_only_while_active_and_never_redeemed(): void
    {
        $owner = $this->userWithRole('owner');
        $customer = Customer::factory()->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', \App\Enums\ProductKind::Egg, \App\Enums\BaseUnit::Piece, null, '10.00');
        $this->lot($egg, $unit, '200', '2026-12-01');

        $neverRedeemed = $this->issueVoucher($customer, '500.00');
        $redeemed = $this->issueVoucher($customer, '500.00');

        $this->actingAs($owner)
            ->post(route('vouchers.cancel', $neverRedeemed))
            ->assertRedirect(route('vouchers.show', $neverRedeemed));

        $this->assertSame(VoucherStatus::Cancelled, $neverRedeemed->fresh()->status);
        $this->assertDatabaseHas('activity_log', [
            'event' => 'vouchers.cancelled',
            'subject_type' => $neverRedeemed->getMorphClass(),
            'subject_id' => $neverRedeemed->id,
        ]);

        $this->actingAs($owner)
            ->post(route('vouchers.cancel', $neverRedeemed))
            ->assertSessionHasErrors('voucher');

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '30', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
                'payments' => [[
                    'method' => 'voucher',
                    'amount' => '300.00',
                    'voucher_code' => $redeemed->code,
                ]],
            ],
        ))->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame('200.00', app(VoucherService::class)->balance($redeemed->fresh()));

        $this->actingAs($owner)
            ->post(route('vouchers.cancel', $redeemed))
            ->assertSessionHasErrors('voucher');

        $this->assertSame(VoucherStatus::Active, $redeemed->fresh()->status);
        $this->assertSame('200.00', app(VoucherService::class)->balance($redeemed->fresh()));

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Wrong order',
        ])->assertRedirect();

        $this->assertSame('500.00', app(VoucherService::class)->balance($redeemed->fresh()));

        // Even after the redemption is reversed, the voucher was redeemed and cannot be cancelled.
        $this->actingAs($owner)
            ->post(route('vouchers.cancel', $redeemed))
            ->assertSessionHasErrors('voucher');

        $this->assertSame(VoucherStatus::Active, $redeemed->fresh()->status);
    }

    private function issueVoucher(
        Customer $customer,
        string $amount,
        string $issuedOn = '2026-12-16',
        ?string $expiresOn = null,
    ): Voucher {
        return app(VoucherService::class)->issue(
            $customer,
            $amount,
            $issuedOn,
            VoucherSource::Manual,
            null,
            null,
            $expiresOn,
        );
    }
}
