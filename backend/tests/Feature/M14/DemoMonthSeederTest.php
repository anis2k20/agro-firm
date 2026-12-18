<?php

namespace Tests\Feature\M14;

use App\Enums\ExpenseCategory;
use App\Enums\ItemType;
use App\Enums\SpeciesCategory;
use App\Enums\TrackingMode;
use App\Models\Activity;
use App\Models\Breed;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Expense;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Shed;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Models\VaccineSchedule;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Models\WaterLog;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\ItemStockService;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Accounting\VoucherService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoMonthSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoMonthSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_demo_month_seeder_builds_the_expected_accounting_state(): void
    {
        $this->seed(DemoMonthSeeder::class);

        $stock = app(ItemStockService::class);

        $feed = Item::query()->where('name_en', 'Layer Feed')->firstOrFail();
        $vaccine = Item::query()->where('name_en', 'Newcastle Vaccine')->firstOrFail();
        $medicine = Item::query()->where('name_en', 'Amoxicillin')->firstOrFail();

        $this->assertSame(ItemType::Feed, $feed->type);
        $this->assertSame('255.000', $stock->currentQuantity($feed));
        $this->assertSame('52.9167', $stock->currentAverageCost($feed));
        $this->assertSame('98.000', $stock->currentQuantity($vaccine));
        $this->assertSame('18.2500', $stock->currentAverageCost($vaccine));
        $this->assertSame('180.000', $stock->currentQuantity($medicine));
        $this->assertSame('2.5000', $stock->currentAverageCost($medicine));

        $this->assertSame(3, Feeding::query()->count());
        $this->assertSame(['793.75'], Feeding::query()->pluck('total_cost')->unique()->values()->all());

        $treatments = Treatment::query()->orderBy('id')->get();
        $this->assertCount(2, $treatments);
        $this->assertSame('36.50', $treatments[0]->total_cost);
        $this->assertSame(['egg', 'meat'], $treatments[0]->withdrawal_applies_to);
        $this->assertSame('50.00', $treatments[1]->total_cost);
        $this->assertSame(['meat'], $treatments[1]->withdrawal_applies_to);

        $expenses = Expense::query()->with('allocations')->orderBy('id')->get();
        $this->assertCount(3, $expenses);
        $this->assertSame(ExpenseCategory::Labor, $expenses[0]->category);
        $this->assertSame('800.00', $expenses[0]->amount);
        $this->assertFalse($expenses[0]->is_shared);
        $this->assertSame(ExpenseCategory::Water, $expenses[1]->category);
        $this->assertSame('350.00', $expenses[1]->amount);
        $this->assertSame(ExpenseCategory::Electricity, $expenses[2]->category);
        $this->assertSame('1000.00', $expenses[2]->amount);
        $this->assertTrue($expenses[2]->is_shared);
        $this->assertSame(
            ['fish' => '333.30', 'poultry' => '666.70'],
            $expenses[2]->allocations
                ->mapWithKeys(fn ($allocation): array => [
                    $allocation->sector->value => (string) $allocation->amount,
                ])
                ->all(),
        );

        $this->assertSame(2, WaterLog::query()->count());
        $this->assertSame(2, VaccineSchedule::query()->count());
        $this->assertSame(1, VaccineSchedule::query()->where('status', 'done')->whereNotNull('treatment_id')->count());
        $this->assertSame(1, VaccineSchedule::query()->where('status', 'pending')->count());

        $eggProduct = Product::query()->where('name_en', 'Egg')->firstOrFail();
        $fishProduct = Product::query()->where('name_en', 'Fish')->firstOrFail();

        $this->assertSame('300.000', $this->remainingLots($eggProduct->getKey()));
        $this->assertSame('30.000', $this->remainingLots($fishProduct->getKey()));

        $sales = Sale::query()->orderBy('id')->get();
        $this->assertCount(3, $sales);
        $this->assertSame('1440.00', $sales[0]->total);
        $this->assertSame('1000.00', $sales[0]->paid_total);
        $this->assertSame('440.00', $sales[0]->due_amount);
        $this->assertSame('5200.00', $sales[1]->total);
        $this->assertSame('5200.00', $sales[1]->paid_total);
        $this->assertNull($sales[1]->customer_id);
        $this->assertSame('1200.00', $sales[2]->total);
        $this->assertSame('900.00', $sales[2]->paid_total);
        $this->assertSame('300.00', $sales[2]->due_amount);

        $return = SaleReturn::query()->firstOrFail();
        $this->assertSame($sales[2]->getKey(), $return->sale_id);
        $this->assertSame('240.00', $return->total);
        $this->assertSame('adjust_due', $return->refund_method->value);
        $this->assertTrue((bool) $return->items()->firstOrFail()->restock);

        $customerA = Customer::query()->where('phone', '01711000001')->firstOrFail();
        $this->assertSame('Rahman Poultry House', $customerA->name);
        $this->assertSame('5000.00', $customerA->credit_limit);
        $this->assertSame(2, Customer::query()->count());

        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('300.00', $ledger->currentDue($customerA));
        $this->assertSame('60.00', $ledger->saleOutstanding($sales[2]));

        $voucher = Voucher::query()->firstOrFail();
        $this->assertSame('500.00', $voucher->amount);
        $this->assertSame(1, VoucherRedemption::query()->count());
        $this->assertSame('0.00', app(VoucherService::class)->balance($voucher));
        $this->assertSame('0.00', app(VoucherService::class)->customerBalance($customerA));

        $quantities = app(UnitQuantityService::class);
        $poultry = LivestockUnit::query()->where('code', 'DEMO-POU-01')->firstOrFail();
        $fishUnit = LivestockUnit::query()->where('code', 'DEMO-FISH-01')->firstOrFail();
        $this->assertSame('118.000', $quantities->currentQuantity($poultry));
        $this->assertSame('500.000', $quantities->currentQuantity($fishUnit));

        $species = Species::query()->where('name_en', 'Chicken')->firstOrFail();
        $this->assertSame(SpeciesCategory::Poultry, $species->category);
        $this->assertTrue(Breed::query()->whereKey($poultry->breed_id)->exists());
        $this->assertTrue(Shed::query()->whereKey($poultry->shed_id)->where('capacity', 500)->exists());
        $this->assertTrue(Pond::query()->whereKey($fishUnit->pond_id)->exists());
        $this->assertSame(TrackingMode::PondCycle, $fishUnit->tracking_mode);
        $this->assertSame(3, Supplier::query()->count());

        $account = CustomerAccount::query()->where('phone', '01711000001')->firstOrFail();
        $this->assertSame($customerA->getKey(), $account->customer_id);
        $this->assertTrue(Hash::check('password', $account->password));

        foreach ([
            'livestock_units.created',
            'unit_events.created',
            'purchases.created',
            'feedings.created',
            'treatments.created',
            'expenses.created',
            'water_logs.created',
            'vaccine_schedules.created',
            'productions.created',
            'sales.created',
            'vouchers.issued',
            'vouchers.redeemed',
            'payments.due_collected',
            'sale_returns.created',
            'portal_accounts.created',
        ] as $event) {
            $this->assertTrue(
                Activity::query()->where('event', $event)->exists(),
                'Missing audit event: '.$event,
            );
        }
    }

    public function test_demo_month_seeder_is_idempotent(): void
    {
        $this->seed(DemoMonthSeeder::class);
        $this->seed(DemoMonthSeeder::class);

        $this->assertSame(2, LivestockUnit::query()->count());
        $this->assertSame(3, Sale::query()->count());
        $this->assertSame(1, Voucher::query()->count());
        $this->assertSame(1, SaleReturn::query()->count());
        $this->assertSame(2, Customer::query()->count());
        $this->assertSame(1, CustomerAccount::query()->count());
        $this->assertSame(3, Supplier::query()->count());
        $this->assertSame(3, Item::query()->count());

        $feed = Item::query()->where('name_en', 'Layer Feed')->firstOrFail();
        $this->assertSame('255.000', app(ItemStockService::class)->currentQuantity($feed));
    }

    public function test_default_database_seeder_does_not_create_demo_month_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(LivestockUnit::query()->where('code', 'DEMO-POU-01')->exists());
        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(0, Supplier::query()->count());
        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(0, Item::query()->count());
        $this->assertDatabaseHas('users', ['email' => 'owner@example.com']);
    }

    public function test_demo_portal_account_can_login_and_sees_demo_balances(): void
    {
        $this->seed(DemoMonthSeeder::class);

        $login = $this->postJson('/api/v1/login', [
            'phone' => '01711000001',
            'password' => 'password',
        ]);

        $login->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.name', 'Rahman Poultry House')
            ->assertJsonPath('data.customer.phone', '01711000001');

        $token = (string) $login->json('data.token');
        $this->assertNotSame('', $token);

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_due', '300.00')
            ->assertJsonPath('data.voucher_balance', '0.00');

        $this->withToken($token)->getJson('/api/v1/purchases')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.invoice_no', Sale::query()->orderByDesc('id')->firstOrFail()->invoice_no);
    }

    private function remainingLots(int $productId): string
    {
        $total = '0.000';

        foreach (ProductLot::query()->where('product_id', $productId)->pluck('quantity_remaining') as $quantity) {
            $total = bcadd($total, (string) $quantity, 3);
        }

        return $total;
    }
}
