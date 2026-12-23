<?php

namespace Tests\Feature\Inertia;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SalesInertiaTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, RefreshDatabase;

    private function createSaleForOwner(?User $owner = null): Sale
    {
        $owner ??= $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'HEN-101']);
        $egg = $this->lotProduct('Farm Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $customer = Customer::factory()->create(['name' => 'Rahim Traders', 'phone' => '01711111111']);
        $this->lot($egg, $unit, '100', now()->subDay()->toDateString());

        $this->actingAs($owner)->post(route('sales.store'), $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '10', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => now()->toDateString(),
                'payments' => [$this->salePaymentPayload('cash', '100.00')],
                'notes' => 'Morning order',
            ],
        ))->assertRedirect();

        return Sale::query()->with('items')->orderByDesc('id')->firstOrFail();
    }

    public function test_index_props_are_whitelisted_and_searchable(): void
    {
        $owner = $this->userWithRole('owner');
        $sale = $this->createSaleForOwner();

        $this->actingAs($owner)->get(route('sales.index', ['q' => $sale->invoice_no]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Index')
                ->where('title', __('admin.sales.title'))
                ->where('hint', __('admin.sales.hint'))
                ->where('filters.q', $sale->invoice_no)
                ->where('can.create', true)
                ->where('urls.index', route('sales.index'))
                ->where('urls.create', route('sales.create'))
                ->where('labels.new', __('admin.sales.new'))
                ->where('labels.invoice_no', __('admin.sales.fields.invoice_no'))
                ->has('records.data', 1)
                ->where('records.data.0', function ($row) use ($sale): bool {
                    $data = is_array($row) ? $row : $row->toArray();
                    $keys = array_keys($data);
                    sort($keys);

                    return $keys === [
                        'customer_name',
                        'due_amount',
                        'id',
                        'invoice_no',
                        'is_cancelled',
                        'paid_total',
                        'show_url',
                        'sold_on',
                        'status',
                        'status_label',
                        'total',
                    ]
                        && $data['id'] === $sale->id
                        && $data['invoice_no'] === $sale->invoice_no
                        && $data['customer_name'] === 'Rahim Traders'
                        && $data['total'] === '100.00'
                        && $data['paid_total'] === '100.00'
                        && $data['due_amount'] === '0.00'
                        && $data['status'] === 'completed'
                        && $data['is_cancelled'] === false
                        && $data['show_url'] === route('sales.show', $sale)
                        && ! array_key_exists('items', $data)
                        && ! array_key_exists('payments', $data);
                })
                ->missing('sales')
            );

        $this->actingAs($owner)->get(route('sales.index', ['q' => 'NO-SUCH-INVOICE']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Index')
                ->has('records.data', 0)
            );
    }

    public function test_create_props_are_whitelisted_and_products_exclude_cost(): void
    {
        $this->assertSame(
            'বিক্রয় রেকর্ড করতে পণ্য ও পরিশোধের তথ্য দিন। স্টক লট থেকে FIFO পদ্ধতিতে অথবা সরাসরি প্রাণিসম্পদ একক থেকে বরাদ্দ হয়।',
            __('admin.sales.create_hint', [], 'bn'),
        );

        $owner = $this->userWithRole('owner');
        $unit = LivestockUnit::factory()->create(['code' => 'HEN-102']);
        $egg = $this->lotProduct('Farm Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, $unit, '100', now()->toDateString());
        $customer = Customer::factory()->create(['name' => 'Rahim Traders']);
        $direct = $this->directProduct('Live Broiler');

        $this->actingAs($owner)->get(route('sales.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Create')
                ->where('title', __('admin.sales.create_title'))
                ->where('hint', 'Add products and payment details to record a sale. Stock is allocated FIFO from lots or directly from live units.')
                ->where('today', now()->toDateString())
                ->where('can.override_withdrawal', true)
                ->where('urls.store', route('sales.store'))
                ->where('urls.index', route('sales.index'))
                ->where('options.customers', fn ($customers): bool => collect($customers)->contains(
                    fn ($label): bool => str_contains((string) $label, 'Rahim Traders')
                ))
                ->where('options.units', fn ($units): bool => collect($units)->contains('HEN-102'))
                ->where('options.payment_methods.cash', __('admin.enums.cash'))
                ->where('options.discount_types.none', __('admin.enums.none'))
                ->where('labels.add_item', __('admin.sales.fields.add_item'))
                ->where('labels.add_payment', __('admin.sales.fields.add_payment'))
                ->where('labels.line_total', __('admin.sales.fields.line_total'))
                ->where('labels.total', __('admin.sales.fields.total'))
                ->where('labels.due_amount', __('admin.sales.fields.due_amount'))
                ->where('labels.cancel', __('admin.common.cancel'))
                ->has('products', 2)
                ->where('products', function ($products) use ($egg, $direct): bool {
                    $rows = collect($products)->map(fn ($product): array => is_array($product) ? $product : $product->toArray());
                    $eggRow = $rows->firstWhere('id', $egg->id);

                    return $rows->every(fn (array $row): bool => ! array_key_exists('cost', $row)
                            && ! array_key_exists('average_cost', $row)
                            && ! array_key_exists('unit_cost', $row))
                        && $eggRow !== null
                        && $eggRow['name'] === 'Farm Egg'
                        && $eggRow['stock_mode'] === 'lot'
                        && $eggRow['default_price'] === '10.00'
                        && $eggRow['lot_remaining'] === '100.000'
                        && $rows->contains('id', $direct->id);
                })
                ->missing('customers')
                ->missing('unitOptions')
                ->missing('productData')
            );

        $this->actingAs($this->userWithRole('cashier'))->get(route('sales.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Create')
                ->where('can.override_withdrawal', false)
            );
    }

    public function test_show_props_are_whitelisted_and_actions_are_role_gated(): void
    {
        $owner = $this->userWithRole('owner');
        $sale = $this->createSaleForOwner($owner);

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Show')
                ->where('title', __('admin.sales.detail_title', ['no' => $sale->invoice_no]))
                ->where('sale.id', $sale->id)
                ->where('sale.invoice_no', $sale->invoice_no)
                ->where('sale.customer_name', 'Rahim Traders')
                ->where('sale.customer_phone', '01711111111')
                ->where('sale.created_by_name', $owner->name)
                ->where('sale.status', 'completed')
                ->where('sale.is_cancelled', false)
                ->where('sale.notes', 'Morning order')
                ->where('sale.withdrawal_overridden', false)
                ->where('sale.totals.total', '100.00')
                ->where('sale.totals.paid_total', '100.00')
                ->where('sale.totals.due_amount', '0.00')
                ->has('sale.items', 1)
                ->where('sale.items.0', function ($item): bool {
                    $data = is_array($item) ? $item : $item->toArray();

                    return $data['product_name'] === 'Farm Egg'
                        && $data['entered_unit'] === 'piece'
                        && $data['entered_qty'] === '10.000'
                        && $data['base_qty'] === '10.000'
                        && $data['unit_price'] === '10.00'
                        && $data['net_total'] === '100.00'
                        && ! array_key_exists('unit_cost', $data)
                        && ! array_key_exists('total_cost', $data)
                        && ! array_key_exists('product', $data)
                        && collect($data['allocations'])->every(fn ($allocation): bool => ! array_key_exists('unit_cost', is_array($allocation) ? $allocation : $allocation->toArray()));
                })
                ->has('sale.payments', 1)
                ->where('sale.payments.0.method_label', __('admin.enums.cash'))
                ->where('sale.payments.0.amount', '100.00')
                ->where('sale.payments.0.is_reversed', false)
                ->has('sale.returns', 0)
                ->where('can.print', true)
                ->where('can.cancel', true)
                ->where('can.return', true)
                ->where('urls.index', route('sales.index'))
                ->where('urls.return_create', route('sales.returns.create', $sale))
                ->where('urls.cancel', route('sales.cancel', $sale))
                ->where('urls.print_a4', route('sales.print', ['sale' => $sale, 'format' => 'a4']))
                ->where('urls.pdf_a4', route('sales.receipt.pdf', ['sale' => $sale, 'format' => 'a4']))
                ->where('labels.return_action', __('admin.sales.return_action'))
                ->where('labels.cancel_action', __('admin.sales.cancel_action'))
                ->missing('sale.creator')
                ->missing('sale.customer')
                ->missing('sale.items.0.product_lot_id')
            );

        $this->actingAs($this->userWithRole('cashier'))->get(route('sales.show', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Show')
                ->where('can.print', true)
                ->where('can.cancel', false)
                ->where('can.return', false)
                ->missing('urls.return_create')
                ->missing('urls.cancel')
                ->missing('labels.return_action')
                ->missing('labels.cancel_action')
                ->missing('labels.cancel_confirm')
            );
    }

    public function test_return_create_props_use_returnable_quantity_and_redirect_cancelled_sales(): void
    {
        $owner = $this->userWithRole('owner');
        $sale = $this->createSaleForOwner();
        $item = $sale->items->firstOrFail();

        $this->actingAs($owner)->get(route('sales.returns.create', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Return')
                ->where('title', __('admin.sales.return_title', ['no' => $sale->invoice_no]))
                ->where('sale.id', $sale->id)
                ->where('sale.invoice_no', $sale->invoice_no)
                ->where('sale.customer_name', 'Rahim Traders')
                ->where('today', now()->toDateString())
                ->where('urls.store', route('sales.returns.store', $sale))
                ->where('urls.show', route('sales.show', $sale))
                ->where('options.refund_methods.cash', __('admin.enums.cash'))
                ->where('labels.return_record', __('admin.sales.return_record'))
                ->has('items', 1)
                ->where('items.0', function ($itemRow) use ($item): bool {
                    $data = is_array($itemRow) ? $itemRow : $itemRow->toArray();

                    return $data['id'] === $item->id
                        && $data['product_name'] === 'Farm Egg'
                        && $data['base_qty'] === '10.000'
                        && $data['returnable_qty'] === '10.000';
                })
                ->missing('sale.items')
                ->missing('sale.created_by_name')
            );

        $this->actingAs($owner)->post(route('sales.cancel', $sale), [
            'cancel_reason' => 'Wrong customer order',
        ])->assertRedirect(route('sales.show', $sale));

        $this->actingAs($owner)->get(route('sales.returns.create', $sale))
            ->assertRedirect(route('sales.show', $sale))
            ->assertSessionHas('error', __('admin.sales.errors.return_cancelled_sale'));

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Show')
                ->where('sale.is_cancelled', true)
                ->where('sale.cancel_reason', 'Wrong customer order')
                ->where('can.cancel', true)
                ->where('can.return', true)
                ->missing('urls.cancel')
                ->missing('urls.return_create')
                ->missing('labels.cancel_action')
                ->missing('labels.return_action')
            );
    }

    public function test_return_validation_errors_and_store_flow_update_show_props(): void
    {
        $owner = $this->userWithRole('owner');
        $sale = $this->createSaleForOwner();
        $item = $sale->items->firstOrFail();

        $this->actingAs($owner)
            ->from(route('sales.returns.create', $sale))
            ->post(route('sales.returns.store', $sale), [
                'returned_on' => now()->addDay()->toDateString(),
                'reason' => '',
                'refund_method' => 'invalid',
                'items' => [[
                    'sale_item_id' => $item->id,
                    'base_qty' => '0',
                ]],
            ])
            ->assertRedirect(route('sales.returns.create', $sale));

        $this->actingAs($owner)->get(route('sales.returns.create', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Return')
                ->has('errors.returned_on')
                ->has('errors.reason')
                ->has('errors.refund_method')
                ->where('errors', function ($errors): bool {
                    $data = is_array($errors) ? $errors : $errors->toArray();

                    return array_key_exists('items.0.base_qty', $data);
                })
            );

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'returned_on' => now()->toDateString(),
            'reason' => 'Damaged eggs',
            'refund_method' => 'cash',
            'items' => [[
                'sale_item_id' => $item->id,
                'base_qty' => '2',
                'restock' => '1',
            ]],
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame(1, SaleReturn::query()->count());

        $this->actingAs($owner)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Show')
                ->has('sale.returns', 1)
                ->where('sale.returns.0.reason', 'Damaged eggs')
                ->where('sale.returns.0.total', '20.00')
                ->where('sale.returns.0.refund_method_label', __('admin.enums.cash'))
            );
    }

    public function test_sale_validation_errors_are_shared_back_to_create_page(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'customer_id' => 999999,
                'sold_on' => now()->addDay()->toDateString(),
                'discount_type' => 'bogus',
                'discount_value' => '-5',
                'items' => [[
                    'product_id' => 999999,
                    'entered_unit' => '',
                    'entered_qty' => '0',
                    'unit_price' => '-1',
                    'line_discount_type' => 'bogus',
                    'line_discount_value' => '-2',
                ]],
                'payments' => [[
                    'method' => 'bogus',
                    'amount' => '-10',
                ]],
            ])
            ->assertRedirect(route('sales.create'));

        $this->actingAs($owner)->get(route('sales.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Create')
                ->has('errors.customer_id')
                ->has('errors.sold_on')
                ->has('errors.discount_type')
                ->has('errors.discount_value')
                ->where('errors', function ($errors): bool {
                    $data = is_array($errors) ? $errors : $errors->toArray();

                    return array_key_exists('items.0.product_id', $data)
                        && array_key_exists('items.0.entered_unit', $data)
                        && array_key_exists('items.0.entered_qty', $data)
                        && array_key_exists('items.0.unit_price', $data)
                        && array_key_exists('payments.0.amount', $data);
                })
            );
    }

    public function test_guests_wrong_roles_and_missing_records_are_blocked(): void
    {
        $sale = $this->createSaleForOwner();
        $this->app['auth']->forgetGuards();

        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('sales.create'))->assertRedirect(route('login'));
        $this->get(route('sales.show', $sale))->assertRedirect(route('login'));
        $this->get(route('sales.returns.create', $sale))->assertRedirect(route('login'));

        $worker = $this->userWithRole('worker');
        $this->actingAs($worker)->get(route('sales.index'))->assertForbidden();
        $this->actingAs($worker)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($worker)->get(route('sales.show', $sale))->assertForbidden();
        $this->actingAs($worker)->get(route('sales.returns.create', $sale))->assertForbidden();

        $cashier = $this->userWithRole('cashier');
        $this->actingAs($cashier)->get(route('sales.returns.create', $sale))->assertForbidden();
        $this->actingAs($cashier)->post(route('sales.cancel', $sale), ['cancel_reason' => 'No'])->assertForbidden();
        $this->actingAs($cashier)->post(route('sales.returns.store', $sale), [])->assertForbidden();

        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->get('/sales/999999')->assertNotFound();
        $this->actingAs($owner)->get('/sales/999999/returns/create')->assertNotFound();
    }
}
