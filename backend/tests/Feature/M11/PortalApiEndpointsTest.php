<?php

namespace Tests\Feature\M11;

use App\Enums\BaseUnit;
use App\Enums\LedgerEntryType;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\LivestockUnit;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Species;
use App\Models\UnitEvent;
use App\Models\VoucherRedemption;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsPortalData;
use Tests\TestCase;

class PortalApiEndpointsTest extends TestCase
{
    use BuildsPortalData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_me_returns_only_customer_summary_fields(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000001');
        $this->createPortalSale($customer);

        $ledger = app(CustomerLedgerService::class);
        $ledger->debit($customer, LedgerEntryType::Sale, '2026-12-15', '300.00');
        $ledger->credit($customer, LedgerEntryType::Payment, '2026-12-15', '120.00');

        $vouchers = app(VoucherService::class);
        $vouchers->issue($customer, '100.00', '2026-12-15', VoucherSource::Manual, expiresOn: '2027-03-15');
        $vouchers->issue($customer, '50.00', '2026-12-15', VoucherSource::Manual, expiresOn: '2027-03-15');

        $token = $this->portalToken($account);
        $redemptionQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$redemptionQueries): void {
            if (str_contains(strtolower($query->sql), 'voucher_redemptions')) {
                $redemptionQueries++;
            }
        });

        $response = $this->withToken($token)->getJson('/api/v1/me');

        $response->assertOk()
            ->assertExactJsonStructure([
                'success',
                'message',
                'data' => ['name', 'phone', 'total_due', 'voucher_balance'],
            ])
            ->assertJsonPath('data.name', $customer->name)
            ->assertJsonPath('data.phone', $account->phone)
            ->assertJsonPath('data.total_due', '180.00')
            ->assertJsonPath('data.voucher_balance', '150.00');

        $this->assertSame(1, $redemptionQueries);
        $this->assertNoForbiddenKeys($response->json());
        $this->assertArrayNotHasKey('credit_limit', $response->json('data'));
    }

    public function test_purchases_are_paginated_scoped_and_whitelisted(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000002');
        $other = $this->createPortalCustomer(['phone' => '01720000003']);

        $older = $this->createPortalSale($customer, [
            'invoice_no' => 'INV-OWN-001',
            'sold_on' => '2026-12-10',
            'total' => '100.00',
            'paid_total' => '100.00',
            'due_amount' => '0.00',
        ]);
        $newer = $this->createPortalSale($customer, [
            'invoice_no' => 'INV-OWN-002',
            'sold_on' => '2026-12-15',
            'total' => '250.50',
            'paid_total' => '50.50',
            'due_amount' => '200.00',
            'status' => 'cancelled',
        ]);
        $foreign = $this->createPortalSale($other, ['invoice_no' => 'INV-OTHER-001']);

        $token = $this->portalToken($account);
        $response = $this->withToken($token)->getJson('/api/v1/purchases');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [[
                    'id',
                    'invoice_no',
                    'sold_on',
                    'total',
                    'paid_total',
                    'due_amount',
                    'status',
                ]],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.invoice_no', 'INV-OWN-002')
            ->assertJsonPath('data.0.sold_on', '2026-12-15')
            ->assertJsonPath('data.0.total', '250.50')
            ->assertJsonPath('data.0.paid_total', '50.50')
            ->assertJsonPath('data.0.due_amount', '200.00')
            ->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonMissing(['invoice_no' => $foreign->invoice_no]);

        $this->assertSame(
            ['id', 'invoice_no', 'sold_on', 'total', 'paid_total', 'due_amount', 'status'],
            array_keys($response->json('data.0')),
        );
        $this->assertNoForbiddenKeys($response->json());
    }

    public function test_purchase_detail_returns_items_payments_and_404s_for_other_customers(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000004');
        $other = $this->createPortalCustomer(['phone' => '01720000005']);

        $product = Product::factory()->create([
            'name_bn' => 'ডিম',
            'name_en' => 'Farm Egg',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Piece->value,
            'unit_options' => null,
            'default_price' => '12.00',
            'portal_visibility' => PortalVisibility::Quantity->value,
            'is_active' => true,
        ]);

        $sale = $this->createPortalSale($customer, [
            'invoice_no' => 'INV-DETAIL-001',
            'sold_on' => '2026-12-16',
            'total' => '300.00',
            'paid_total' => '120.00',
            'due_amount' => '180.00',
        ], [
            'entered_unit' => 'dozen',
            'entered_qty' => '2.000',
            'unit_price' => '12.50',
            'net_total' => '300.00',
        ], $product);

        $this->createPortalPayment($sale, $customer, [
            'method' => 'bkash',
            'amount' => '120.00',
            'paid_on' => '2026-12-16',
        ]);
        $this->createPortalPayment($sale, $customer, [
            'method' => 'cash',
            'amount' => '99.00',
            'paid_on' => '2026-12-16',
            'reversed_at' => '2026-12-17 10:00:00',
        ]);

        $foreignSale = $this->createPortalSale($other, ['invoice_no' => 'INV-FOREIGN-001']);

        $token = $this->portalToken($account);
        $response = $this->withToken($token)->getJson('/api/v1/purchases/'.$sale->id);

        $response->assertOk()
            ->assertJsonPath('data.id', $sale->id)
            ->assertJsonPath('data.invoice_no', 'INV-DETAIL-001')
            ->assertJsonPath('data.items.0.product_name', 'Farm Egg')
            ->assertJsonPath('data.items.0.quantity', '2.000')
            ->assertJsonPath('data.items.0.unit', 'dozen')
            ->assertJsonPath('data.items.0.unit_price', '12.50')
            ->assertJsonPath('data.items.0.net_total', '300.00')
            ->assertJsonPath('data.payments.0.method', 'bkash')
            ->assertJsonPath('data.payments.0.amount', '120.00')
            ->assertJsonPath('data.payments.0.paid_on', '2026-12-16');

        $this->assertSame(
            ['product_name', 'quantity', 'unit', 'unit_price', 'net_total'],
            array_keys($response->json('data.items.0')),
        );
        $this->assertSame(
            ['method', 'amount', 'paid_on'],
            array_keys($response->json('data.payments.0')),
        );
        $this->assertCount(1, $response->json('data.payments'));
        $this->assertNoForbiddenKeys($response->json());

        $this->withToken($token)->getJson('/api/v1/purchases/'.$foreignSale->id)
            ->assertNotFound()
            ->assertExactJsonStructure(['success', 'message'])
            ->assertJsonPath('success', false);

        $this->withToken($token)->getJson('/api/v1/purchases/999999')
            ->assertNotFound()
            ->assertExactJsonStructure(['success', 'message']);
    }

    public function test_purchase_receipt_is_scoped_and_returns_pdf(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000006');
        $other = $this->createPortalCustomer(['phone' => '01720000007']);
        $sale = $this->createPortalSale($customer, ['invoice_no' => 'INV-RECEIPT-001']);
        $foreignSale = $this->createPortalSale($other);

        $token = $this->portalToken($account);

        $this->withToken($token)->get('/api/v1/purchases/'.$foreignSale->id.'/receipt')
            ->assertNotFound()
            ->assertExactJsonStructure(['success', 'message']);

        if (! is_file('/usr/bin/google-chrome')) {
            $this->markTestSkipped('Chromium is required for the portal receipt PDF test.');
        }

        $response = $this->withToken($token)->get('/api/v1/purchases/'.$sale->id.'/receipt?format=a4');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_payments_are_paginated_scoped_and_exclude_reversed(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000008');
        $other = $this->createPortalCustomer(['phone' => '01720000009']);

        $sale = $this->createPortalSale($customer, ['invoice_no' => 'INV-PAY-001']);
        $this->createPortalPayment($sale, $customer, [
            'type' => 'sale_payment',
            'method' => 'cash',
            'amount' => '120.00',
            'paid_on' => '2026-12-15',
        ]);
        Payment::create([
            'sale_id' => null,
            'customer_id' => $customer->id,
            'type' => 'due_collection',
            'method' => 'bank',
            'amount' => '50.00',
            'paid_on' => '2026-12-16',
            'reference' => null,
            'reversed_at' => null,
        ]);
        $this->createPortalPayment($sale, $customer, [
            'amount' => '33.00',
            'paid_on' => '2026-12-17',
            'reversed_at' => '2026-12-17 12:00:00',
        ]);
        $foreignSale = $this->createPortalSale($other);
        $this->createPortalPayment($foreignSale, $other, ['amount' => '77.00']);

        $token = $this->portalToken($account);
        $response = $this->withToken($token)->getJson('/api/v1/payments');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [[
                    'id',
                    'invoice_no',
                    'type',
                    'method',
                    'amount',
                    'paid_on',
                ]],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.type', 'due_collection')
            ->assertJsonPath('data.0.method', 'bank')
            ->assertJsonPath('data.0.amount', '50.00')
            ->assertJsonPath('data.0.invoice_no', null)
            ->assertJsonPath('data.1.invoice_no', 'INV-PAY-001')
            ->assertJsonPath('data.1.method', 'cash')
            ->assertJsonMissing(['amount' => '77.00'])
            ->assertJsonMissing(['amount' => '33.00']);

        $this->assertNoForbiddenKeys($response->json());
    }

    public function test_vouchers_return_own_balances_and_status(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000010');
        $other = $this->createPortalCustomer(['phone' => '01720000011']);

        $voucher = app(VoucherService::class)->issue(
            $customer,
            '500.00',
            '2026-12-15',
            VoucherSource::Manual,
            expiresOn: '2027-03-15',
        );

        $sale = $this->createPortalSale($customer);
        $payment = $this->createPortalPayment($sale, $customer, [
            'method' => 'voucher',
            'amount' => '200.00',
            'reference' => $voucher->code,
        ]);
        VoucherRedemption::create([
            'voucher_id' => $voucher->id,
            'sale_id' => $sale->id,
            'payment_id' => $payment->id,
            'amount' => '200.00',
            'reversed_at' => null,
            'created_by' => null,
        ]);

        $foreignVoucher = app(VoucherService::class)->issue(
            $other,
            '999.00',
            '2026-12-15',
            VoucherSource::Manual,
            expiresOn: '2027-03-15',
        );
        $secondVoucher = app(VoucherService::class)->issue(
            $customer,
            '75.00',
            '2026-12-15',
            VoucherSource::Manual,
            expiresOn: '2027-03-15',
        );

        $token = $this->portalToken($account);
        $redemptionQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$redemptionQueries): void {
            if (str_contains(strtolower($query->sql), 'voucher_redemptions')) {
                $redemptionQueries++;
            }
        });

        $response = $this->withToken($token)->getJson('/api/v1/vouchers');

        $response->assertOk()
            ->assertExactJsonStructure([
                'success',
                'message',
                'data' => [
                    ['code', 'amount', 'balance', 'expires_on', 'status'],
                    ['code', 'amount', 'balance', 'expires_on', 'status'],
                ],
            ])
            ->assertJsonPath('data.0.code', $secondVoucher->code)
            ->assertJsonPath('data.0.amount', '75.00')
            ->assertJsonPath('data.0.balance', '75.00')
            ->assertJsonPath('data.1.code', $voucher->code)
            ->assertJsonPath('data.1.amount', '500.00')
            ->assertJsonPath('data.1.balance', '300.00')
            ->assertJsonPath('data.0.expires_on', '2027-03-15')
            ->assertJsonPath('data.0.status', 'active')
            ->assertJsonMissing(['code' => $foreignVoucher->code]);

        $this->assertSame(1, $redemptionQueries);
        $this->assertNoForbiddenKeys($response->json());
    }

    public function test_stock_visibility_modes_and_hidden_or_inactive_products(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000012');
        $unit = LivestockUnit::factory()->create();

        $quantityProduct = Product::factory()->create([
            'name_bn' => 'ডিম',
            'name_en' => 'Quantity Eggs',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Piece->value,
            'unit_options' => null,
            'default_price' => '12.00',
            'portal_visibility' => PortalVisibility::Quantity->value,
            'is_active' => true,
        ]);
        ProductLot::factory()->create([
            'product_id' => $quantityProduct->id,
            'livestock_unit_id' => $unit->id,
            'production_id' => null,
            'produced_on' => '2026-12-01',
            'quantity_in' => '10.000',
            'quantity_remaining' => '10.000',
        ]);
        ProductLot::factory()->create([
            'product_id' => $quantityProduct->id,
            'livestock_unit_id' => $unit->id,
            'production_id' => null,
            'produced_on' => '2026-12-02',
            'quantity_in' => '5.500',
            'quantity_remaining' => '2.500',
        ]);

        $availableProduct = Product::factory()->create([
            'name_bn' => 'মাছ',
            'name_en' => 'Available Fish',
            'kind' => ProductKind::Fish->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Kg->value,
            'unit_options' => null,
            'default_price' => '250.00',
            'portal_visibility' => PortalVisibility::Availability->value,
            'is_active' => true,
        ]);
        ProductLot::factory()->create([
            'product_id' => $availableProduct->id,
            'livestock_unit_id' => $unit->id,
            'production_id' => null,
            'produced_on' => '2026-12-01',
            'quantity_in' => '3.000',
            'quantity_remaining' => '3.000',
        ]);

        $unavailableProduct = Product::factory()->create([
            'name_bn' => 'দুধ',
            'name_en' => 'Empty Milk',
            'kind' => ProductKind::Milk->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Liter->value,
            'unit_options' => null,
            'default_price' => '80.00',
            'portal_visibility' => PortalVisibility::Availability->value,
            'is_active' => true,
        ]);

        $hiddenProduct = Product::factory()->create([
            'name_en' => 'Hidden Product',
            'portal_visibility' => PortalVisibility::Hidden->value,
            'is_active' => true,
        ]);

        $inactiveProduct = Product::factory()->create([
            'name_en' => 'Inactive Product',
            'portal_visibility' => PortalVisibility::Quantity->value,
            'is_active' => false,
        ]);

        $species = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $directUnit = LivestockUnit::factory()->create([
            'species_id' => $species->id,
            'status' => 'running',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $directUnit->id,
            'type' => 'purchase',
            'quantity' => '7.000',
        ]);
        $directProduct = Product::factory()->create([
            'name_en' => 'Live Birds',
            'kind' => ProductKind::Bird->value,
            'stock_mode' => StockMode::Direct->value,
            'base_unit' => BaseUnit::Head->value,
            'unit_options' => null,
            'default_price' => '350.00',
            'portal_visibility' => PortalVisibility::Quantity->value,
            'is_active' => true,
        ]);

        $token = $this->portalToken($account);
        $response = $this->withToken($token)->getJson('/api/v1/stock');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [[
                    'product_name',
                    'unit',
                    'price',
                    'available',
                ]],
            ]);

        $rows = collect($response->json('data'))->keyBy('product_name');
        $this->assertTrue($rows->has('Quantity Eggs'));
        $this->assertSame(12.5, $rows['Quantity Eggs']['available']);
        $this->assertSame('piece', $rows['Quantity Eggs']['unit']);
        $this->assertSame('12.00', $rows['Quantity Eggs']['price']);

        $this->assertTrue($rows->has('Available Fish'));
        $this->assertTrue($rows['Available Fish']['available']);
        $this->assertTrue($rows->has('Empty Milk'));
        $this->assertFalse($rows['Empty Milk']['available']);

        $this->assertTrue($rows->has('Live Birds'));
        $this->assertSame(7, $rows['Live Birds']['available']);

        $this->assertFalse($rows->has($hiddenProduct->name_en));
        $this->assertFalse($rows->has($inactiveProduct->name_en));
        $this->assertTrue($rows->has($directProduct->name_en));

        $this->assertNoForbiddenKeys($response->json());
        $this->assertArrayNotHasKey('id', $rows['Quantity Eggs']);
    }

    public function test_forbidden_keys_never_appear_on_any_portal_endpoint(): void
    {
        [$customer, $account] = $this->portalIdentity('01720000013');
        $sale = $this->createPortalSale($customer, ['invoice_no' => 'INV-LEAK-001']);
        $this->createPortalPayment($sale, $customer);
        app(VoucherService::class)->issue(
            $customer,
            '50.00',
            '2026-12-15',
            VoucherSource::Manual,
            expiresOn: '2027-03-15',
        );

        $loginPayload = [
            'phone' => $account->phone,
            'password' => 'secret123',
        ];

        $loginResponse = $this->postJson('/api/v1/login', $loginPayload);
        $loginResponse->assertOk();
        $this->assertNoForbiddenKeys($loginResponse->json());

        $token = (string) $loginResponse->json('data.token');

        $responses = [
            $this->withToken($token)->getJson('/api/v1/me'),
            $this->withToken($token)->getJson('/api/v1/purchases'),
            $this->withToken($token)->getJson('/api/v1/purchases/'.$sale->id),
            $this->withToken($token)->getJson('/api/v1/payments'),
            $this->withToken($token)->getJson('/api/v1/vouchers'),
            $this->withToken($token)->getJson('/api/v1/stock'),
            $this->withToken($token)->postJson('/api/v1/logout'),
        ];

        foreach ($responses as $response) {
            $response->assertOk();
            $this->assertNoForbiddenKeys($response->json());
        }
    }

    /**
     * @return array{0: Customer, 1: CustomerAccount}
     */
    private function portalIdentity(string $phone): array
    {
        $customer = $this->createPortalCustomer(['phone' => $phone]);
        $account = $this->createPortalAccount($customer, ['phone' => $phone]);

        return [$customer, $account];
    }
}
