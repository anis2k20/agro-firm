<?php

namespace Database\Seeders;

use App\Actions\Customers\CollectDue;
use App\Actions\Livestock\CreateLivestockUnit;
use App\Actions\Livestock\RecordUnitEvent;
use App\Actions\Production\RecordProduction;
use App\Actions\Sales\CreateSale;
use App\Actions\Sales\RecordReturn;
use App\Actions\Stock\RecordPurchase;
use App\Actions\Usage\RecordExpense;
use App\Actions\Usage\RecordFeeding;
use App\Actions\Usage\RecordTreatment;
use App\Actions\Vouchers\IssueVoucher;
use App\Enums\ExpenseCategory;
use App\Enums\ItemType;
use App\Enums\ItemUnit;
use App\Enums\SpeciesCategory;
use App\Models\Breed;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Product;
use App\Models\Shed;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Models\User;
use App\Models\VaccineSchedule;
use App\Models\WaterLog;
use App\Support\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Opt-in realistic demo month for QA, rehearsals and onboarding.
 *
 * Run explicitly with: php artisan db:seed --class=DemoMonthSeeder
 *
 * Uses only the production Actions/Services (bcmath, transactions, audit logs)
 * so every balance is produced by the real accounting rules. All dates are
 * relative to today so the demo always looks current. Never use this seeder
 * with demo passwords/accounts on a production server.
 */
class DemoMonthSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(DatabaseSeeder::class);

            $owner = User::query()
                ->where('email', 'owner@example.com')
                ->lockForUpdate()
                ->firstOrFail();

            if (LivestockUnit::query()->where('code', 'DEMO-POU-01')->exists()) {
                return;
            }

            $today = CarbonImmutable::today();
            $dayAgo = static fn (int $days): string => $today->subDays($days)->toDateString();

            $guard = Auth::guard('web');
            $previousUser = $guard->user();
            $guard->setUser($owner);

            try {
                $chicken = Species::query()->where('name_en', 'Chicken')->firstOrFail();
                $layer = Breed::query()
                    ->where('species_id', $chicken->getKey())
                    ->where('name_en', 'Layer')
                    ->firstOrFail();
                $fishSpecies = Species::query()->where('name_en', 'Fish')->firstOrFail();
                $eggProduct = Product::query()->where('name_en', 'Egg')->firstOrFail();
                $fishProduct = Product::query()->where('name_en', 'Fish')->firstOrFail();

                $feedSupplier = Supplier::query()->firstOrCreate(
                    ['name' => 'Dhaka Feed House'],
                    ['phone' => '01712000101', 'address' => 'Mirpur, Dhaka', 'notes' => 'Demo feed supplier'],
                );
                $vetSupplier = Supplier::query()->firstOrCreate(
                    ['name' => 'Agro Vet Supplies'],
                    ['phone' => '01712000102', 'address' => 'Farmgate, Dhaka', 'notes' => 'Demo veterinary supplier'],
                );
                $hatchery = Supplier::query()->firstOrCreate(
                    ['name' => 'Green Valley Hatchery'],
                    ['phone' => '01712000103', 'address' => 'Savar, Dhaka', 'notes' => 'Demo poultry and fish seed supplier'],
                );

                $shed = Shed::query()->firstOrCreate(
                    ['name' => 'Poultry Shed 1'],
                    [
                        'species_category' => SpeciesCategory::Poultry->value,
                        'capacity' => 500,
                        'notes' => 'Demo layer shed',
                    ],
                );
                $pond = Pond::query()->firstOrCreate(
                    ['name' => 'Fish Pond 1'],
                    [
                        'area_decimal' => '25.00',
                        'depth_ft' => '4.50',
                        'is_active' => true,
                        'notes' => 'Demo carp pond',
                    ],
                );

                $feed = Item::query()->firstOrCreate(
                    ['name_en' => 'Layer Feed'],
                    [
                        'type' => ItemType::Feed->value,
                        'name_bn' => 'লেয়ার ফিড',
                        'unit' => ItemUnit::Kg->value,
                        'reorder_level' => '50.000',
                        'default_withdrawal_days' => 0,
                        'is_active' => true,
                    ],
                );
                $vaccine = Item::query()->firstOrCreate(
                    ['name_en' => 'Newcastle Vaccine'],
                    [
                        'type' => ItemType::Vaccine->value,
                        'name_bn' => 'নিউক্যাসল ভ্যাকসিন',
                        'unit' => ItemUnit::Dose->value,
                        'reorder_level' => '20.000',
                        'default_withdrawal_days' => 7,
                        'is_active' => true,
                    ],
                );
                $medicine = Item::query()->firstOrCreate(
                    ['name_en' => 'Amoxicillin'],
                    [
                        'type' => ItemType::Medicine->value,
                        'name_bn' => 'অ্যামোক্সিসিলিন',
                        'unit' => ItemUnit::Ml->value,
                        'reorder_level' => '30.000',
                        'default_withdrawal_days' => 5,
                        'is_active' => true,
                    ],
                );

                $customerA = Customer::query()->firstOrCreate(
                    ['phone' => '01711000001'],
                    [
                        'name' => 'Rahman Poultry House',
                        'address' => 'Savar, Dhaka',
                        'credit_limit' => '5000.00',
                        'notes' => 'Demo credit customer',
                        'is_active' => true,
                    ],
                );
                Customer::query()->firstOrCreate(
                    ['phone' => '01711000002'],
                    [
                        'name' => 'Karim Fish Trader',
                        'address' => 'Gazipur',
                        'credit_limit' => '3000.00',
                        'notes' => 'Demo customer',
                        'is_active' => true,
                    ],
                );

                $portalAccount = CustomerAccount::query()->firstOrCreate(
                    ['phone' => '01711000001'],
                    [
                        'customer_id' => $customerA->getKey(),
                        'password' => 'password',
                        'is_active' => true,
                    ],
                );

                if ($portalAccount->wasRecentlyCreated) {
                    AuditLogger::log(
                        'portal_accounts.created',
                        $portalAccount,
                        [],
                        [
                            'customer_id' => $portalAccount->customer_id,
                            'phone' => $portalAccount->phone,
                            'is_active' => (bool) $portalAccount->is_active,
                        ],
                    );
                }

                // Units and initial purchase events (auth context is the owner).
                $createUnit = app(CreateLivestockUnit::class);
                $eventAction = app(RecordUnitEvent::class);

                $poultry = $createUnit->handle([
                    'code' => 'DEMO-POU-01',
                    'tracking_mode' => 'batch',
                    'species_id' => $chicken->getKey(),
                    'breed_id' => $layer->getKey(),
                    'shed_id' => $shed->getKey(),
                    'started_on' => $dayAgo(20),
                    'notes' => 'Demo month layer flock',
                ]);
                $eventAction->handle($poultry, [
                    'type' => 'purchase',
                    'occurred_on' => $dayAgo(20),
                    'quantity' => '120.000',
                    'amount' => '18000.00',
                    'transport_cost' => '1200.00',
                    'supplier_id' => $hatchery->getKey(),
                    'notes' => 'Initial 120 layer chicks',
                ]);
                $eventAction->handle($poultry, [
                    'type' => 'death',
                    'occurred_on' => $dayAgo(18),
                    'quantity' => '1.000',
                    'cause' => 'Natural',
                    'notes' => 'Demo mortality entry 1',
                ]);
                $eventAction->handle($poultry, [
                    'type' => 'death',
                    'occurred_on' => $dayAgo(15),
                    'quantity' => '1.000',
                    'cause' => 'Natural',
                    'notes' => 'Demo mortality entry 2',
                ]);

                $fishUnit = $createUnit->handle([
                    'code' => 'DEMO-FISH-01',
                    'tracking_mode' => 'pond_cycle',
                    'species_id' => $fishSpecies->getKey(),
                    'pond_id' => $pond->getKey(),
                    'started_on' => $dayAgo(15),
                    'stockings' => [[
                        'species_id' => $fishSpecies->getKey(),
                        'quantity' => 500,
                        'avg_weight_g' => '15.00',
                        'stocked_on' => $dayAgo(15),
                    ]],
                    'notes' => 'Demo month carp polyculture cycle',
                ]);
                $eventAction->handle($fishUnit, [
                    'type' => 'purchase',
                    'occurred_on' => $dayAgo(15),
                    'quantity' => '500.000',
                    'amount' => '5000.00',
                    'transport_cost' => '500.00',
                    'supplier_id' => $hatchery->getKey(),
                    'notes' => '500 fingerlings',
                ]);

                // Purchases of feed and veterinary items.
                $purchaseAction = app(RecordPurchase::class);
                $purchaseAction->handle([
                    'supplier_id' => $feedSupplier->getKey(),
                    'purchased_on' => $dayAgo(16),
                    'paid_amount' => '8000.00',
                    'items' => [[
                        'item_id' => $feed->getKey(),
                        'quantity' => '200.000',
                        'unit_price' => '52.5000',
                    ]],
                    'notes' => 'Demo feed purchase 1',
                ]);
                $purchaseAction->handle([
                    'supplier_id' => $vetSupplier->getKey(),
                    'purchased_on' => $dayAgo(14),
                    'paid_amount' => '2325.00',
                    'items' => [
                        [
                            'item_id' => $vaccine->getKey(),
                            'quantity' => '100.000',
                            'unit_price' => '18.2500',
                        ],
                        [
                            'item_id' => $medicine->getKey(),
                            'quantity' => '200.000',
                            'unit_price' => '2.5000',
                        ],
                    ],
                    'notes' => 'Demo vaccine and medicine purchase',
                ]);
                $purchaseAction->handle([
                    'supplier_id' => $feedSupplier->getKey(),
                    'purchased_on' => $dayAgo(13),
                    'paid_amount' => '5375.00',
                    'items' => [[
                        'item_id' => $feed->getKey(),
                        'quantity' => '100.000',
                        'unit_price' => '53.7500',
                    ]],
                    'notes' => 'Demo feed purchase 2',
                ]);

                // Feedings: 45 kg total, 15 kg each at 52.9167 average cost.
                $feedingAction = app(RecordFeeding::class);
                $feedingAction->handle([
                    'livestock_unit_id' => $poultry->getKey(),
                    'item_id' => $feed->getKey(),
                    'fed_on' => $dayAgo(11),
                    'quantity' => '15.000',
                    'notes' => 'Demo morning feed - poultry',
                ]);
                $feedingAction->handle([
                    'livestock_unit_id' => $fishUnit->getKey(),
                    'item_id' => $feed->getKey(),
                    'fed_on' => $dayAgo(10),
                    'quantity' => '15.000',
                    'notes' => 'Demo pond feed',
                ]);
                $feedingAction->handle([
                    'livestock_unit_id' => $poultry->getKey(),
                    'item_id' => $feed->getKey(),
                    'fed_on' => $dayAgo(9),
                    'quantity' => '15.000',
                    'notes' => 'Demo afternoon feed - poultry',
                ]);

                // Treatments with withdrawal periods that expire before sales.
                $treatmentAction = app(RecordTreatment::class);
                /** @var Treatment $vaccination */
                $vaccination = $treatmentAction->handle([
                    'livestock_unit_id' => $poultry->getKey(),
                    'item_id' => $vaccine->getKey(),
                    'kind' => 'vaccination',
                    'given_on' => $dayAgo(12),
                    'dose_text' => '1 dose per bird in drinking water',
                    'quantity' => '2.000',
                    'withdrawal_until' => $dayAgo(8),
                    'withdrawal_applies_to' => ['egg', 'meat'],
                    'notes' => 'Demo Newcastle booster',
                ]);
                $treatmentAction->handle([
                    'livestock_unit_id' => $fishUnit->getKey(),
                    'item_id' => $medicine->getKey(),
                    'kind' => 'treatment',
                    'given_on' => $dayAgo(11),
                    'dose_text' => '20 ml in feed for 3 days',
                    'quantity' => '20.000',
                    'withdrawal_until' => $dayAgo(6),
                    'withdrawal_applies_to' => ['meat'],
                    'notes' => 'Demo fish medication',
                ]);

                // Expenses: two direct and one shared electricity bill.
                $expenseAction = app(RecordExpense::class);
                $expenseAction->handle([
                    'category' => ExpenseCategory::Labor->value,
                    'expense_date' => $dayAgo(11),
                    'amount' => '800.00',
                    'description' => 'Shed cleaning labor',
                    'livestock_unit_id' => $poultry->getKey(),
                    'is_shared' => false,
                ]);
                $expenseAction->handle([
                    'category' => ExpenseCategory::Water->value,
                    'expense_date' => $dayAgo(10),
                    'amount' => '350.00',
                    'description' => 'Pond water pumping',
                    'livestock_unit_id' => $fishUnit->getKey(),
                    'is_shared' => false,
                ]);
                $expenseAction->handle([
                    'category' => ExpenseCategory::Electricity->value,
                    'expense_date' => $dayAgo(6),
                    'amount' => '1000.00',
                    'description' => 'Farm electricity bill',
                    'is_shared' => true,
                    'allocations' => [
                        ['sector' => 'fish', 'percent' => '33.33'],
                        ['sector' => 'poultry', 'percent' => '66.67'],
                    ],
                ]);

                // Water quality checks.
                $waterRows = [
                    [
                        'logged_on' => $dayAgo(11),
                        'ph' => '7.40',
                        'temperature_c' => '28.5',
                        'dissolved_oxygen' => '5.80',
                        'notes' => 'Demo water check 1',
                    ],
                    [
                        'logged_on' => $dayAgo(4),
                        'ph' => '7.60',
                        'temperature_c' => '29.0',
                        'dissolved_oxygen' => '5.50',
                        'notes' => 'Demo water check 2',
                    ],
                ];

                foreach ($waterRows as $row) {
                    $log = WaterLog::create([
                        'pond_id' => $pond->getKey(),
                        'livestock_unit_id' => $fishUnit->getKey(),
                        'logged_on' => $row['logged_on'],
                        'ph' => $row['ph'],
                        'temperature_c' => $row['temperature_c'],
                        'dissolved_oxygen' => $row['dissolved_oxygen'],
                        'notes' => $row['notes'],
                        'created_by' => $owner->getKey(),
                    ]);

                    AuditLogger::log(
                        'water_logs.created',
                        $log,
                        [],
                        array_intersect_key($log->getAttributes(), array_flip($log->getFillable())),
                    );
                }

                // One completed and one upcoming vaccine schedule.
                $schedules = [
                    [
                        'livestock_unit_id' => $poultry->getKey(),
                        'item_id' => $vaccine->getKey(),
                        'title' => 'Newcastle booster',
                        'due_on' => $dayAgo(14),
                        'status' => 'done',
                        'treatment_id' => $vaccination->getKey(),
                    ],
                    [
                        'livestock_unit_id' => $poultry->getKey(),
                        'item_id' => $vaccine->getKey(),
                        'title' => 'Newcastle booster follow-up',
                        'due_on' => $today->addDays(2)->toDateString(),
                        'status' => 'pending',
                        'treatment_id' => null,
                    ],
                ];

                foreach ($schedules as $row) {
                    $schedule = VaccineSchedule::create($row + ['created_by' => $owner->getKey()]);

                    AuditLogger::log(
                        'vaccine_schedules.created',
                        $schedule,
                        [],
                        array_intersect_key($schedule->getAttributes(), array_flip($schedule->getFillable())),
                    );
                }

                // Production: 500 eggs across four days and 50 kg fish.
                $productionAction = app(RecordProduction::class);

                foreach ([
                    [$dayAgo(12), '120.000'],
                    [$dayAgo(10), '140.000'],
                    [$dayAgo(8), '130.000'],
                    [$dayAgo(6), '110.000'],
                ] as [$producedOn, $quantity]) {
                    $productionAction->handle([
                        'livestock_unit_id' => $poultry->getKey(),
                        'product_id' => $eggProduct->getKey(),
                        'produced_on' => $producedOn,
                        'quantity' => $quantity,
                        'notes' => 'Demo egg collection',
                    ]);
                }

                $productionAction->handle([
                    'livestock_unit_id' => $fishUnit->getKey(),
                    'product_id' => $fishProduct->getKey(),
                    'produced_on' => $dayAgo(9),
                    'quantity' => '50.000',
                    'notes' => 'Demo fish harvest',
                ]);

                // Sales, voucher, due collection and a partial return.
                $saleAction = app(CreateSale::class);

                $saleAction->handle([
                    'customer_id' => $customerA->getKey(),
                    'sold_on' => $dayAgo(7),
                    'discount_type' => 'none',
                    'discount_value' => '0',
                    'confirm_withdrawal' => false,
                    'items' => [[
                        'product_id' => $eggProduct->getKey(),
                        'entered_unit' => 'piece',
                        'entered_qty' => '120.000',
                        'unit_price' => '12.00',
                        'line_discount_type' => 'none',
                        'line_discount_value' => '0',
                    ]],
                    'payments' => [[
                        'method' => 'cash',
                        'amount' => '1000.00',
                        'paid_on' => $dayAgo(7),
                        'reference' => 'DEMO-CASH-001',
                    ]],
                ]);

                $saleAction->handle([
                    'sold_on' => $dayAgo(5),
                    'discount_type' => 'none',
                    'discount_value' => '0',
                    'confirm_withdrawal' => false,
                    'items' => [[
                        'product_id' => $fishProduct->getKey(),
                        'entered_unit' => 'kg',
                        'entered_qty' => '20.000',
                        'unit_price' => '260.00',
                        'line_discount_type' => 'none',
                        'line_discount_value' => '0',
                    ]],
                    'payments' => [[
                        'method' => 'cash',
                        'amount' => '5200.00',
                        'paid_on' => $dayAgo(5),
                        'reference' => 'DEMO-CASH-002',
                    ]],
                ]);

                $voucher = app(IssueVoucher::class)->handle([
                    'customer_id' => $customerA->getKey(),
                    'amount' => '500.00',
                    'issued_on' => $dayAgo(4),
                    'notes' => 'Demo goodwill voucher',
                ]);

                app(CollectDue::class)->handle([
                    'customer_id' => $customerA->getKey(),
                    'amount' => '200.00',
                    'method' => 'cash',
                    'paid_on' => $dayAgo(3),
                    'reference' => 'DEMO-DUE-001',
                ]);

                $sale3 = $saleAction->handle([
                    'customer_id' => $customerA->getKey(),
                    'sold_on' => $dayAgo(2),
                    'discount_type' => 'none',
                    'discount_value' => '0',
                    'confirm_withdrawal' => false,
                    'items' => [[
                        'product_id' => $eggProduct->getKey(),
                        'entered_unit' => 'piece',
                        'entered_qty' => '100.000',
                        'unit_price' => '12.00',
                        'line_discount_type' => 'none',
                        'line_discount_value' => '0',
                    ]],
                    'payments' => [
                        [
                            'method' => 'voucher',
                            'amount' => '500.00',
                            'voucher_code' => $voucher->code,
                            'paid_on' => $dayAgo(2),
                        ],
                        [
                            'method' => 'cash',
                            'amount' => '400.00',
                            'paid_on' => $dayAgo(2),
                            'reference' => 'DEMO-CASH-003',
                        ],
                    ],
                ]);

                $sale3Item = $sale3->items()->firstOrFail();

                app(RecordReturn::class)->handle($sale3, [
                    'returned_on' => $dayAgo(1),
                    'reason' => 'Broken eggs returned by customer',
                    'refund_method' => 'adjust_due',
                    'items' => [[
                        'sale_item_id' => $sale3Item->getKey(),
                        'base_qty' => '20.000',
                        'restock' => true,
                    ]],
                ]);
            } finally {
                if ($previousUser !== null) {
                    $guard->setUser($previousUser);
                } else {
                    $guard->forgetUser();
                }
            }
        });
    }
}
