<?php

namespace Tests\Feature\Inertia;

use App\Enums\ItemUnit;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class PurchasesInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_index_props_are_whitelisted_and_searchable(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create(['name' => 'Feed Supplier']);
        $item = Item::factory()->create(['name_en' => 'Layer feed']);
        $purchase = Purchase::factory()->create([
            'purchase_no' => 'PUR-2026-0001',
            'supplier_id' => $supplier->id,
            'purchased_on' => '2026-01-15',
            'total' => '100.00',
            'paid_amount' => '40.00',
            'created_by' => $owner->id,
        ]);
        PurchaseItem::factory()->for($purchase)->for($item)->create([
            'quantity' => '2.000',
            'unit_price' => '50.0000',
            'line_total' => '100.00',
        ]);
        Purchase::factory()->create(['purchase_no' => 'PUR-2026-0002']);

        $response = $this->actingAs($owner)->get('/purchases?q=0001');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Purchases/Index')
            ->where('title', __('admin.purchases.title'))
            ->where('filters', ['q' => '0001'])
            ->where('can.create', true)
            ->where('urls.index', route('purchases.index'))
            ->where('urls.create', route('purchases.create'))
            ->where('labels.new', __('admin.purchases.new'))
            ->where('labels.purchase_no', __('admin.purchases.fields.purchase_no'))
            ->has('records.data', 1)
            ->where('records.data.0', function ($row) use ($purchase): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['id'] === $purchase->id
                    && $data['purchase_no'] === 'PUR-2026-0001'
                    && $data['supplier_name'] === 'Feed Supplier'
                    && $data['purchased_on'] === '15/01/2026'
                    && $data['items_count'] === 1
                    && $data['total'] === '100.00'
                    && $data['paid_amount'] === '40.00'
                    && $data['is_voided'] === false
                    && $data['show_url'] === route('purchases.show', $purchase)
                    && ! array_key_exists('supplier', $data)
                    && ! array_key_exists('items', $data);
            })
            ->missing('purchases')
        );

        $response->assertDontSee('PUR-2026-0002');
    }

    public function test_create_page_props_contain_options_defaults_and_labels(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create(['name' => 'Feed Supplier']);
        $item = Item::factory()->create(['name_en' => 'Layer feed']);

        $this->actingAs($owner)->get(route('purchases.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Create')
                ->where('title', __('admin.purchases.create_title'))
                ->where('hint', __('admin.purchases.create_hint'))
                ->where('today', now()->toDateString())
                ->where('defaults.purchased_on', now()->toDateString())
                ->where('defaults.paid_amount', '0.00')
                ->where('urls.store', route('purchases.store'))
                ->where('urls.index', route('purchases.index'))
                ->where('options.suppliers', fn ($suppliers): bool => collect($suppliers)->contains('Feed Supplier'))
                ->where('options.items', function ($items) use ($item): bool {
                    $data = is_array($items) ? $items : $items->toArray();
                    $label = $data[$item->id] ?? null;

                    return is_string($label) && str_contains($label, 'Layer feed');
                })
                ->where('labels.summary', __('admin.purchases.sections.summary'))
                ->where('labels.add_item', __('admin.purchases.fields.add_item'))
                ->missing('purchase')
                ->missing('supplierOptions')
                ->missing('itemOptions')
            );
    }

    public function test_show_props_are_whitelisted_and_void_gated(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create(['name' => 'Feed Supplier']);
        $item = Item::factory()->create(['name_en' => 'Layer feed', 'unit' => ItemUnit::Kg->value]);
        $purchase = Purchase::factory()->create([
            'purchase_no' => 'PUR-2026-0001',
            'supplier_id' => $supplier->id,
            'purchased_on' => '2026-01-15',
            'total' => '100.00',
            'paid_amount' => '40.00',
            'notes' => 'First delivery',
            'created_by' => $owner->id,
        ]);
        PurchaseItem::factory()->for($purchase)->for($item)->create([
            'quantity' => '2.000',
            'unit_price' => '50.0000',
            'line_total' => '100.00',
        ]);

        $response = $this->actingAs($owner)->get(route('purchases.show', $purchase));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Purchases/Show')
            ->where('title', __('admin.purchases.detail_title', ['no' => 'PUR-2026-0001']))
            ->where('purchase.id', $purchase->id)
            ->where('purchase.purchase_no', 'PUR-2026-0001')
            ->where('purchase.supplier_name', 'Feed Supplier')
            ->where('purchase.purchased_on', '15/01/2026')
            ->where('purchase.total', '100.00')
            ->where('purchase.paid_amount', '40.00')
            ->where('purchase.created_by_name', $owner->name)
            ->where('purchase.notes', 'First delivery')
            ->where('purchase.is_voided', false)
            ->where('can.void', true)
            ->where('urls.index', route('purchases.index'))
            ->where('urls.void', route('purchases.void', $purchase))
            ->where('labels.void_hint', __('admin.purchases.fields.void_hint'))
            ->has('items', 1)
            ->where('items.0', function ($row): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['line'] === 1
                    && $data['item_name'] === 'Layer feed'
                    && $data['quantity'] === '2.000'
                    && $data['unit_label'] === __('admin.enums.kg')
                    && $data['unit_price'] === '50.0000'
                    && $data['line_total'] === '100.00';
            })
            ->missing('purchase.supplier')
            ->missing('purchase.items')
            ->missing('purchase.creator')
            ->missing('purchase.voider')
        );

        $voided = Purchase::factory()->voided()->create([
            'supplier_id' => $supplier->id,
            'voided_by' => $owner->id,
        ]);

        $this->actingAs($owner)->get(route('purchases.show', $voided))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Show')
                ->where('purchase.is_voided', true)
                ->where('purchase.void_reason', 'Test void')
                ->where('purchase.voided_by_name', $owner->name)
                ->where('can.void', false)
            );
    }

    public function test_validation_errors_are_shared_back_to_the_create_page_including_nested_items(): void
    {
        $owner = $this->userWithRole('owner');
        $item = Item::factory()->create();

        $this->actingAs($owner)
            ->from(route('purchases.create'))
            ->post(route('purchases.store'), [
                'supplier_id' => 999999,
                'purchased_on' => now()->addDay()->toDateString(),
                'paid_amount' => '-1',
                'items' => [
                    ['item_id' => $item->id, 'quantity' => '0', 'unit_price' => '-5'],
                ],
            ])
            ->assertRedirect(route('purchases.create'));

        $this->actingAs($owner)->get(route('purchases.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Create')
                ->has('errors')
                ->has('errors.supplier_id')
                ->has('errors.purchased_on')
                ->has('errors.paid_amount')
                ->where('errors', function ($errors): bool {
                    $data = is_array($errors) ? $errors : $errors->toArray();
                    $encoded = (string) json_encode($data);

                    return array_key_exists('items.0.quantity', $data)
                        && array_key_exists('items.0.unit_price', $data)
                        && str_contains($encoded, 'items.0.quantity');
                })
            );

        $this->actingAs($owner)
            ->from(route('purchases.create'))
            ->post(route('purchases.store'), [
                'supplier_id' => Supplier::factory()->create()->id,
                'purchased_on' => now()->toDateString(),
                'paid_amount' => '0.00',
                'items' => [],
            ])
            ->assertRedirect(route('purchases.create'));

        $this->actingAs($owner)->get(route('purchases.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Create')
                ->has('errors.items')
            );
    }

    public function test_store_void_and_repeat_void_flow_updates_show_props(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'paid_amount' => '100',
            'items' => [
                ['item_id' => $item->id, 'quantity' => '2', 'unit_price' => '50'],
            ],
        ])->assertRedirect();

        $purchase = Purchase::query()->orderByDesc('id')->firstOrFail();

        $this->actingAs($owner)->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Show')
                ->where('purchase.total', '100.00')
                ->where('purchase.is_voided', false)
                ->where('can.void', true)
                ->has('items', 1)
            );

        $this->actingAs($owner)
            ->post(route('purchases.void', $purchase), ['void_reason' => 'Wrong invoice'])
            ->assertRedirect(route('purchases.show', $purchase))
            ->assertSessionHas('status', __('admin.messages.purchase_voided'));

        $this->actingAs($owner)->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Show')
                ->where('purchase.is_voided', true)
                ->where('purchase.void_reason', 'Wrong invoice')
                ->where('can.void', false)
            );

        $this->actingAs($owner)
            ->post(route('purchases.void', $purchase), ['void_reason' => 'Again'])
            ->assertSessionHasErrors('void_reason');
    }

    public function test_guests_wrong_roles_and_missing_purchases_are_blocked(): void
    {
        $purchase = Purchase::factory()->create();

        $this->get('/purchases')->assertRedirect(route('login'));
        $this->get('/purchases/create')->assertRedirect(route('login'));
        $this->get(route('purchases.show', $purchase))->assertRedirect(route('login'));

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/purchases')->assertForbidden();
            $this->actingAs($user)->get('/purchases/create')->assertForbidden();
            $this->actingAs($user)->get(route('purchases.show', $purchase))->assertForbidden();
            $this->actingAs($user)
                ->post(route('purchases.void', $purchase), ['void_reason' => 'Not allowed'])
                ->assertForbidden();
        }

        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->get('/purchases/999999')->assertNotFound();
        $this->actingAs($owner)->post('/purchases/999999/void', ['void_reason' => 'Ghost'])->assertNotFound();
    }
}
