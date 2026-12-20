<?php

namespace Tests\Feature\Inertia;

use App\Enums\ExpenseCategory;
use App\Enums\ItemType;
use App\Enums\ProductKind;
use App\Enums\SaleStatus;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Enums\UnitEventType;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Expense;
use App\Models\Feeding;
use App\Models\Item;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemAllocation;
use App\Models\Species;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Models\User;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ReportsInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_all_report_pages_render_expected_inertia_components_and_meta(): void
    {
        $owner = $this->userWithRole('owner');
        $this->seedFixture();

        $pages = [
            'units' => ['Reports/Units', ['dates', 'sector', 'unit', 'product'], ['products', 'sectors', 'units']],
            'sectors' => ['Reports/Sectors', ['dates', 'sector', 'unit', 'product'], ['products', 'sectors', 'units']],
            'farm' => ['Reports/Farm', ['dates', 'sector', 'unit', 'product'], ['products', 'sectors', 'units']],
            'usage' => ['Reports/Usage', ['dates', 'sector', 'unit', 'item_type'], ['item_types', 'sectors', 'units']],
            'fcr' => ['Reports/Fcr', ['dates', 'sector', 'unit'], ['sectors', 'units']],
            'mortality' => ['Reports/Mortality', ['dates', 'sector', 'unit'], ['sectors', 'units']],
            'dues' => ['Reports/Dues', ['dates'], []],
            'sales' => ['Reports/Sales', ['dates', 'sector', 'unit', 'product'], ['products', 'sectors', 'units']],
            'stock' => ['Reports/Stock', ['sector', 'unit', 'product', 'item_type'], ['item_types', 'products', 'sectors', 'units']],
        ];

        foreach ($pages as $type => [$component, $fields, $optionKeys]) {
            $this->actingAs($owner)->get(route('reports.'.$type))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component($component)
                    ->where('title', __('admin.reports.'.$type.'.title'))
                    ->where('subtitle', __('admin.reports.'.$type.'.subtitle'))
                    ->where('filters', [
                        'date_from' => null,
                        'date_to' => null,
                        'sector' => null,
                        'unit_id' => null,
                        'product_id' => null,
                        'item_type' => null,
                    ])
                    ->where('fields', $fields)
                    ->where('options', function ($options) use ($optionKeys): bool {
                        $data = is_array($options) ? $options : $options->toArray();
                        $keys = array_keys($data);
                        sort($keys);

                        return $keys === $optionKeys;
                    })
                    ->where('urls.index', route('reports.'.$type))
                    ->where('urls.export', route('reports.export', ['type' => $type]))
                    ->where('labels.filters.filter', __('admin.common.filter'))
                    ->where('labels.filters.reset', __('admin.common.reset'))
                    ->where('labels.filters.export', __('admin.reports.export'))
                    ->where('labels.filters.none', __('admin.common.none'))
                    ->where('labels.filters.date_from', __('admin.reports.filters.date_from'))
                    ->where('labels.filters.date_to', __('admin.reports.filters.date_to'))
                    ->where('labels.filters.sector', __('admin.reports.filters.sector'))
                    ->where('labels.filters.unit', __('admin.reports.filters.unit'))
                    ->where('labels.filters.product', __('admin.reports.filters.product'))
                    ->where('labels.filters.item_type', __('admin.reports.filters.item_type'))
                    ->missing('users')
                    ->missing('settings')
                    ->missing('customers')
                    ->missing('items')
                    ->missing('sales')
                    ->missing('livestockUnits'));
        }
    }

    public function test_filter_values_are_normalized_and_export_link_keeps_active_filters(): void
    {
        $owner = $this->userWithRole('owner');
        $this->seedFixture();

        $captured = new \stdClass;
        $captured->exportUrl = null;

        $this->actingAs($owner)->get(route('reports.units', [
            'date_from' => '2026-12-31',
            'date_to' => '2026-12-01',
            'sector' => 'fish',
            'unit_id' => '7',
            'product_id' => '5',
            'item_type' => 'medicine',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Units')
                ->where('filters.date_from', '2026-12-01')
                ->where('filters.date_to', '2026-12-31')
                ->where('filters.sector', 'fish')
                ->where('filters.unit_id', 7)
                ->where('filters.product_id', 5)
                ->where('filters.item_type', 'medicine')
                ->where('urls.export', function ($url) use ($captured): bool {
                    $captured->exportUrl = $url;

                    return true;
                }));

        $exportUrl = $captured->exportUrl;
        $this->assertIsString($exportUrl);
        $path = parse_url($exportUrl, PHP_URL_PATH);
        $this->assertSame('/reports/export/units', $path);

        $query = [];
        parse_str((string) parse_url($exportUrl, PHP_URL_QUERY), $query);
        ksort($query);

        $expectedQuery = [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
            'item_type' => 'medicine',
            'product_id' => '5',
            'sector' => 'fish',
            'unit_id' => '7',
        ];
        ksort($expectedQuery);
        $this->assertSame($expectedQuery, $query);

        $this->actingAs($owner)->get(route('reports.units', [
            'date_from' => '2026-02-30',
            'date_to' => 'bad',
            'sector' => 'aliens',
            'unit_id' => '-3',
            'product_id' => '0',
            'item_type' => 'rocket',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Units')
                ->where('filters.date_from', null)
                ->where('filters.date_to', null)
                ->where('filters.sector', null)
                ->where('filters.unit_id', null)
                ->where('filters.product_id', null)
                ->where('filters.item_type', null)
                ->where('urls.export', route('reports.export', ['type' => 'units'])));
    }

    public function test_unit_cost_reports_expose_only_whitelisted_rows_and_totals(): void
    {
        $owner = $this->userWithRole('owner');
        $this->seedFixture();

        $this->actingAs($owner)->get(route('reports.units'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Units')
                ->has('report.shared', fn (Assert $shared) => $shared
                    ->where('total_shared', '0.00')
                    ->where('allocated', '0.00')
                    ->where('unallocated', '0.00'))
                ->has('report.rows', 1)
                ->where('report.rows.0', function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'code',
                        'cost_per_unit',
                        'direct',
                        'feeding',
                        'id',
                        'invested_so_far',
                        'is_final',
                        'is_loss',
                        'output_qty',
                        'profit',
                        'purchase',
                        'revenue',
                        'revenue_so_far',
                        'sector_label',
                        'shared',
                        'show_url',
                        'status',
                        'status_label',
                        'total_cost',
                        'transport',
                        'treatment',
                    ]
                        && $data['code'] === 'LU-REPORT'
                        && $data['is_final'] === true
                        && $data['revenue'] === '3000.00'
                        && $data['feeding'] === '111.11'
                        && $data['treatment'] === '55.06'
                        && $data['direct'] === '100.00'
                        && $data['show_url'] === route('livestock-units.show', $data['id'])
                        && ! array_key_exists('started_on', $data)
                        && ! array_key_exists('closed_on', $data);
                })
                ->where('report.totals', function ($totals): bool {
                    $data = is_array($totals) ? $totals : $totals->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'direct',
                        'feeding',
                        'invested',
                        'output_qty',
                        'profit',
                        'purchase',
                        'revenue',
                        'revenue_so_far',
                        'shared',
                        'total_cost',
                        'transport',
                        'treatment',
                    ];
                }));

        $this->actingAs($owner)->get(route('reports.sectors'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Sectors')
                ->has('report.groups', 1)
                ->where('report.groups.0.label', 'Poultry')
                ->where('report.groups.0.total_label', __('admin.reports.sectors.sector_total', ['sector' => 'Poultry']))
                ->where('report.groups.0.rows.0', function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'code',
                        'direct',
                        'feeding',
                        'id',
                        'invested_so_far',
                        'is_final',
                        'profit',
                        'purchase',
                        'revenue',
                        'revenue_so_far',
                        'shared',
                        'show_url',
                        'status_label',
                        'total_cost',
                        'transport',
                        'treatment',
                    ]
                        && ! array_key_exists('is_loss', $data)
                        && ! array_key_exists('sector_label', $data);
                }));

        $this->actingAs($owner)->get(route('reports.farm'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Farm')
                ->where('report.summary', function ($summary): bool {
                    $data = is_array($summary) ? $summary : $summary->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'direct',
                        'feeding',
                        'investment',
                        'is_loss',
                        'profit',
                        'purchase',
                        'revenue',
                        'revenue_so_far',
                        'shared',
                        'total_cost',
                        'total_shared',
                        'transport',
                        'treatment',
                        'unallocated',
                    ]
                        && $data['revenue'] === '3000.00'
                        && $data['total_cost'] === '1366.17'
                        && $data['profit'] === '1633.83'
                        && ! array_key_exists('final_revenue', $data)
                        && ! array_key_exists('final_cost', $data);
                })
                ->where('report.cash', function ($cash): bool {
                    $data = is_array($cash) ? $cash : $cash->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'cash_refunds',
                        'collections',
                        'expenses',
                        'net',
                        'purchases_paid',
                        'spending',
                    ];
                })
                ->where('report.groups.0.rows.0', function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'code',
                        'id',
                        'invested_so_far',
                        'is_final',
                        'profit',
                        'revenue',
                        'revenue_so_far',
                        'show_url',
                        'status_label',
                        'total_cost',
                    ];
                }));
    }

    public function test_operational_reports_and_dues_and_sales_expose_only_whitelisted_rows(): void
    {
        $owner = $this->userWithRole('owner');
        $this->seedFixture();

        $this->actingAs($owner)->get(route('reports.usage'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Usage')
                ->where('report.include_costs', true)
                ->has('report.rows', 2)
                ->where('report.rows', function ($rows): bool {
                    $rows = collect($rows)->keyBy('name');
                    $feed = $rows['Report Feed'];
                    $keys = array_keys($feed);
                    sort($keys);

                    return $keys === [
                        'item_id',
                        'name',
                        'quantity',
                        'total_cost',
                        'type',
                        'type_label',
                        'unit_label',
                    ]
                        && $feed['quantity'] === '10.101'
                        && $feed['total_cost'] === '111.11'
                        && $rows['Report Medicine']['total_cost'] === '55.06';
                })
                ->where('report.totals.quantity', '15.106')
                ->where('report.totals.total_cost', '166.17')
                ->where('labels.fields.total_cost', __('admin.reports.usage.fields.total_cost')));

        $this->actingAs($owner)->get(route('reports.fcr'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Fcr')
                ->has('report.rows', 1)
                ->where('report.rows.0', function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'alive_qty',
                        'code',
                        'estimated_biomass',
                        'fcr',
                        'feed_kg',
                        'gain',
                        'id',
                        'initial_biomass',
                        'latest_avg_weight',
                        'sector_label',
                        'sold_weight',
                        'status_label',
                    ]
                        && $data['code'] === 'LU-REPORT'
                        && ! array_key_exists('has_weight_data', $data)
                        && ! array_key_exists('sector', $data);
                }));

        $this->actingAs($owner)->get(route('reports.mortality'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Mortality')
                ->has('report.rows', 1)
                ->where('report.rows.0', function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'born',
                        'code',
                        'deaths',
                        'denominator',
                        'id',
                        'initial',
                        'purchased',
                        'rate',
                        'sector_label',
                        'status_label',
                    ]
                        && $data['purchased'] === '100.000'
                        && $data['born'] === '10.000'
                        && $data['deaths'] === '5.000'
                        && is_string($data['rate'])
                        && str_ends_with($data['rate'], '%')
                        && ! array_key_exists('sector', $data);
                })
                ->where('report.totals.rate', '4.55%'));

        $this->actingAs($owner)->get(route('reports.dues'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Dues')
                ->where('report.include_credit_limit', true)
                ->where('report.has_activity', false)
                ->has('report.rows', 1)
                ->where('report.rows.0', function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'credit_limit',
                        'current_due',
                        'customer_id',
                        'name',
                        'open_invoices',
                        'phone',
                        'show_url',
                    ]
                        && $data['name'] === 'Report Due Customer'
                        && $data['current_due'] === '400.00'
                        && $data['credit_limit'] === '5000.00'
                        && $data['show_url'] === route('customers.show', $data['customer_id'])
                        && ! array_key_exists('period_debit', $data)
                        && ! array_key_exists('period_credit', $data);
                })
                ->where('report.totals', function ($totals): bool {
                    $data = is_array($totals) ? $totals : $totals->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === ['open_invoices', 'total_due']
                        && $data['total_due'] === '400.00';
                })
                ->where('labels.fields.credit_limit', __('admin.reports.dues.fields.credit_limit'))
                ->missing('labels.fields.period_debit')
                ->missing('labels.fields.period_credit'));

        $this->actingAs($owner)->get(route('reports.dues', [
            'date_from' => '2026-12-17',
            'date_to' => '2026-12-17',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Dues')
                ->where('report.has_activity', true)
                ->where('report.rows.0.period_debit', '0.00')
                ->where('report.rows.0.period_credit', '100.00')
                ->where('report.totals.period_debit', '0.00')
                ->where('report.totals.period_credit', '100.00')
                ->where('labels.fields.period_debit', __('admin.reports.dues.fields.period_debit'))
                ->where('labels.fields.period_credit', __('admin.reports.dues.fields.period_credit')));

        $this->actingAs($owner)->get(route('reports.sales'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Sales')
                ->has('report.rows', 2)
                ->where('report.rows', function ($rows): bool {
                    $rows = collect($rows)->keyBy('invoice_no');
                    $completed = $rows['INV-REPORT-001'];
                    $cancelled = $rows['INV-REPORT-CANCEL'];
                    $keys = array_keys($completed);
                    sort($keys);

                    return $keys === [
                        'current_due',
                        'customer_name',
                        'discount_total',
                        'id',
                        'invoice_no',
                        'returns_total',
                        'show_url',
                        'sold_on',
                        'status',
                        'status_label',
                        'subtotal',
                        'total',
                    ]
                        && $completed['sold_on'] === '16/12/2026'
                        && $completed['customer_name'] === 'Report Due Customer'
                        && $completed['status'] === 'completed'
                        && $completed['show_url'] === route('sales.show', $completed['id'])
                        && $cancelled['customer_name'] === null
                        && $cancelled['status'] === 'cancelled'
                        && $cancelled['current_due'] === null
                        && $completed['status_label'] === __('admin.enums.completed');
                })
                ->where('labels.walk_in', __('admin.sales.walk_in'))
                ->where('report.totals.completed_count', 1)
                ->where('report.totals.cancelled_count', 1)
                ->where('report.totals.total', '3000.00'));

        $this->actingAs($owner)->get(route('reports.stock'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Stock')
                ->where('report.include_costs', true)
                ->where('report.low_stock_count', 1)
                ->has('report.items', 2)
                ->where('report.items', function ($items): bool {
                    $items = collect($items)->keyBy('name');
                    $feed = $items['Report Feed'];
                    $keys = array_keys($feed);
                    sort($keys);

                    return $keys === [
                        'average_cost',
                        'id',
                        'is_low',
                        'name',
                        'quantity',
                        'type',
                        'type_label',
                        'unit_label',
                    ]
                        && $feed['quantity'] === '20.000'
                        && $feed['average_cost'] === '333.3333'
                        && $feed['is_low'] === true
                        && $items['Report Medicine']['average_cost'] === '10.0000';
                })
                ->has('report.product_lots', 1)
                ->where('report.product_lots.0', function ($lot): bool {
                    $data = is_array($lot) ? $lot : $lot->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'kind_label',
                        'name',
                        'product_id',
                        'quantity_remaining',
                        'unit_label',
                    ]
                        && $data['name'] === 'Report Egg'
                        && $data['quantity_remaining'] === '12.000';
                }));
    }

    public function test_operational_viewer_gets_no_cost_labels_or_values(): void
    {
        $this->seedM1Roles();
        $ops = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $ops->givePermissionTo(['reports.operational']);
        $this->seedFixture();

        $usageResponse = $this->actingAs($ops)->get(route('reports.usage'))
            ->assertOk()
            ->assertDontSee(__('admin.reports.usage.fields.total_cost'))
            ->assertDontSee('111.11')
            ->assertDontSee('55.06');

        $usageResponse->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Usage')
            ->where('report.include_costs', false)
            ->where('report.rows', function ($rows): bool {
                return collect($rows)->every(function ($row): bool {
                    $data = is_array($row) ? $row : $row->toArray();

                    return ! array_key_exists('total_cost', $data);
                });
            })
            ->where('report.totals', function ($totals): bool {
                $data = is_array($totals) ? $totals : $totals->toArray();

                return ! array_key_exists('total_cost', $data) && $data['quantity'] === '15.106';
            })
            ->missing('labels.fields.total_cost'));

        $stockResponse = $this->actingAs($ops)->get(route('reports.stock'))
            ->assertOk()
            ->assertDontSee(__('admin.reports.stock.fields.average_cost'))
            ->assertDontSee('333.3333')
            ->assertDontSee('10.0000');

        $stockResponse->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Stock')
            ->where('report.include_costs', false)
            ->where('report.items', function ($items): bool {
                return collect($items)->every(function ($item): bool {
                    $data = is_array($item) ? $item : $item->toArray();

                    return ! array_key_exists('average_cost', $data);
                });
            })
            ->missing('labels.fields.average_cost'));

        $this->actingAs($ops)->get(route('reports.units'))->assertForbidden();
    }

    public function test_dues_credit_limit_is_withheld_without_permission(): void
    {
        $manager = $this->userWithRole('manager');
        $this->seedFixture();

        $response = $this->actingAs($manager)->get(route('reports.dues'))
            ->assertOk()
            ->assertDontSee(__('admin.reports.dues.fields.credit_limit'))
            ->assertDontSee('5000.00');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Dues')
            ->where('report.include_credit_limit', false)
            ->where('report.rows.0', function ($row): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return ! array_key_exists('credit_limit', $data)
                    && array_key_exists('show_url', $data);
            })
            ->missing('labels.fields.credit_limit'));
    }

    public function test_report_links_are_omitted_without_target_module_permissions(): void
    {
        $this->seedM1Roles();
        $limited = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $limited->givePermissionTo(['reports.profit', 'reports.operational']);
        $this->seedFixture();

        $this->actingAs($limited)->get(route('reports.units'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Units')
                ->missing('report.rows.0.show_url')
                ->where('report.rows.0.code', 'LU-REPORT'));

        $this->actingAs($limited)->get(route('reports.sectors'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Sectors')
                ->missing('report.groups.0.rows.0.show_url'));

        $this->actingAs($limited)->get(route('reports.farm'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Farm')
                ->missing('report.groups.0.rows.0.show_url'));

        $this->actingAs($limited)->get(route('reports.dues'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Dues')
                ->missing('report.rows.0.show_url'));

        $this->actingAs($limited)->get(route('reports.sales'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Sales')
                ->missing('report.rows.0.show_url'));
    }

    private function seedFixture(): void
    {
        $poultry = Species::factory()->create(['category' => SpeciesCategory::Poultry->value]);
        $unit = LivestockUnit::factory()->create([
            'code' => 'LU-REPORT',
            'species_id' => $poultry->id,
            'started_on' => '2026-12-01',
            'closed_on' => '2026-12-15',
            'status' => 'sold_out',
        ]);

        $feed = Item::factory()->create([
            'type' => ItemType::Feed->value,
            'name_en' => 'Report Feed',
            'name_bn' => 'রিপোর্ট ফিড',
            'unit' => 'kg',
            'reorder_level' => '25.000',
            'is_active' => true,
        ]);
        $medicine = Item::factory()->create([
            'type' => ItemType::Medicine->value,
            'name_en' => 'Report Medicine',
            'name_bn' => 'রিপোর্ট ওষুধ',
            'unit' => 'ml',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        $purchase = Purchase::factory()->create();
        app(ItemStockService::class)->recordInflow($feed, '20.000', '333.3333', '2026-12-01', $purchase);
        app(ItemStockService::class)->recordInflow($medicine, '100.000', '10.0000', '2026-12-01', $purchase);

        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Purchase->value,
            'occurred_on' => '2026-12-01',
            'quantity' => '100.000',
            'amount' => '1000.00',
            'transport_cost' => '100.00',
            'weight_kg' => '10.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Birth->value,
            'occurred_on' => '2026-12-02',
            'quantity' => '10.000',
            'weight_kg' => null,
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Death->value,
            'occurred_on' => '2026-12-05',
            'quantity' => '5.000',
        ]);
        UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->id,
            'type' => UnitEventType::Weight->value,
            'occurred_on' => '2026-12-10',
            'quantity' => null,
            'weight_kg' => '2.000',
        ]);

        Feeding::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $feed->id,
            'fed_on' => '2026-12-06',
            'quantity' => '10.101',
            'unit_cost' => '11.0000',
            'total_cost' => '111.11',
        ]);
        Treatment::factory()->create([
            'livestock_unit_id' => $unit->id,
            'item_id' => $medicine->id,
            'given_on' => '2026-12-07',
            'quantity' => '5.005',
            'unit_cost' => '11.0000',
            'total_cost' => '55.06',
        ]);
        Expense::factory()->create([
            'category' => ExpenseCategory::Repair->value,
            'expense_date' => '2026-12-07',
            'amount' => '100.00',
            'livestock_unit_id' => $unit->id,
            'is_shared' => false,
        ]);

        $product = Product::factory()->create([
            'name_en' => 'Report Egg',
            'name_bn' => 'রিপোর্ট ডিম',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'piece',
            'default_price' => '10.00',
            'is_active' => true,
        ]);

        $customer = Customer::factory()->withCreditLimit('5000.00')->create([
            'name' => 'Report Due Customer',
            'phone' => '01711111111',
        ]);

        $sale = Sale::create([
            'invoice_no' => 'INV-REPORT-001',
            'customer_id' => $customer->id,
            'sold_on' => '2026-12-16',
            'subtotal' => '3000.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '3000.00',
            'paid_total' => '0.00',
            'due_amount' => '3000.00',
            'status' => SaleStatus::Completed->value,
        ]);
        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'entered_unit' => 'piece',
            'entered_qty' => '300.000',
            'base_qty' => '300.000',
            'weight_kg' => null,
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '3000.00',
            'net_total' => '3000.00',
        ]);
        SaleItemAllocation::create([
            'sale_item_id' => $saleItem->id,
            'livestock_unit_id' => $unit->id,
            'quantity' => '300.000',
            'revenue' => '3000.00',
        ]);

        $cancelledSale = Sale::create([
            'invoice_no' => 'INV-REPORT-CANCEL',
            'customer_id' => null,
            'sold_on' => '2026-12-17',
            'subtotal' => '500.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '500.00',
            'paid_total' => '0.00',
            'due_amount' => '500.00',
            'status' => SaleStatus::Cancelled->value,
        ]);
        SaleItem::create([
            'sale_id' => $cancelledSale->id,
            'product_id' => $product->id,
            'entered_unit' => 'piece',
            'entered_qty' => '50.000',
            'base_qty' => '50.000',
            'weight_kg' => null,
            'unit_price' => '10.00',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '500.00',
            'net_total' => '500.00',
        ]);

        ProductLot::factory()->create([
            'product_id' => $product->id,
            'livestock_unit_id' => $unit->id,
            'production_id' => null,
            'produced_on' => '2026-12-10',
            'quantity_in' => '12.000',
            'quantity_remaining' => '12.000',
        ]);

        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'sale',
            'entry_date' => '2026-12-16',
            'debit' => '500.00',
            'credit' => '0.00',
            'balance_after' => '500.00',
            'note' => 'Report due',
        ]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'entry_type' => 'payment',
            'entry_date' => '2026-12-17',
            'debit' => '0.00',
            'credit' => '100.00',
            'balance_after' => '400.00',
            'note' => 'Report collection',
        ]);
    }
}
