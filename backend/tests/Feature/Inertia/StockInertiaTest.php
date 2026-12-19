<?php

namespace Tests\Feature\Inertia;

use App\Enums\ItemType;
use App\Enums\ItemUnit;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class StockInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_sees_whitelisted_stock_rows_with_average_cost(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create([
            'name_en' => 'Layer feed',
            'name_bn' => 'লেয়ার ফিড',
            'type' => ItemType::Feed->value,
            'unit' => ItemUnit::Kg->value,
            'reorder_level' => '50.000',
        ]);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'quantity' => '100', 'unit_price' => '50']],
        ])->assertRedirect();

        $purchase = Purchase::query()->orderByDesc('id')->firstOrFail();
        app(ItemStockService::class)->consume($item, '20.000', now()->toDateString(), $purchase);

        $response = $this->actingAs($owner)->get(route('stock.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Stock/Index')
            ->where('title', __('admin.stock.title'))
            ->where('hint', __('admin.purchases.create_hint'))
            ->where('can.see_costs', true)
            ->has('labels.average_cost')
            ->where('labels.low_stock', __('admin.stock.low_stock'))
            ->where('labels.in_stock', __('admin.stock.in_stock'))
            ->where('labels.empty', __('admin.stock.empty'))
            ->has('records.data', 1)
            ->where('records.data.0', function ($row): bool {
                $data = is_array($row) ? $row : $row->toArray();

                return $data['id'] > 0
                    && $data['name'] === 'Layer feed'
                    && $data['type_label'] === __('admin.enums.feed')
                    && $data['unit_label'] === __('admin.enums.kg')
                    && $data['quantity'] === '80.000'
                    && $data['average_cost'] === '50.0000'
                    && $data['reorder_level'] === '50.000'
                    && $data['is_low'] === false
                    && ! array_key_exists('item', $data)
                    && ! array_key_exists('movements', $data);
            })
            ->missing('items')
            ->missing('snapshots')
        );
    }

    public function test_restricted_roles_receive_no_average_cost_prop_or_label(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create([
            'name_en' => 'Layer feed',
            'reorder_level' => '0.000',
        ]);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'items' => [['item_id' => $item->id, 'quantity' => '100', 'unit_price' => '50']],
        ])->assertRedirect();

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $response = $this->actingAs($user)->get(route('stock.index'));

            $response->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('can.see_costs', false)
                ->missing('labels.average_cost')
                ->where('records.data.0.name', 'Layer feed')
                ->where('records.data.0.quantity', '100.000')
                ->missing('records.data.0.average_cost')
            );

            $response->assertDontSee('50.0000')
                ->assertDontSee(__('admin.stock.fields.average_cost'))
                ->assertDontSee('average_cost');
        }
    }

    public function test_stock_rows_are_paginated_at_25_per_page(): void
    {
        $owner = $this->userWithRole('owner');

        foreach (range(1, 26) as $i) {
            Item::factory()->create([
                'name_en' => sprintf('Item %02d', $i),
                'reorder_level' => '0.000',
            ]);
        }

        $this->actingAs($owner)->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->has('records.data', 25)
                ->where('records.total', 26)
                ->where('records.last_page', 2)
                ->where('records.data.0.name', 'Item 01')
                ->where('records.next_page_url', fn (string $url): bool => str_contains($url, 'page=2'))
            );
    }

    public function test_guests_are_redirected_and_users_without_permission_are_forbidden(): void
    {
        $this->get('/stock')->assertRedirect(route('login'));

        $user = User::factory()->create(['locale' => 'en', 'is_active' => true]);

        $this->actingAs($user)->get('/stock')->assertForbidden();
    }

    public function test_empty_state_is_exposed_via_labels(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get('/stock')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('records.data', [])
                ->where('labels.empty', __('admin.stock.empty'))
            );
    }
}
