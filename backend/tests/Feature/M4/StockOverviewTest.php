<?php

namespace Tests\Feature\M4;

use App\Enums\ItemUnit;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Accounting\ItemStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class StockOverviewTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_stock_overview_shows_quantity_average_cost_and_low_stock_flag(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();

        $inStock = Item::factory()->create([
            'name_en' => 'Layer feed',
            'unit' => ItemUnit::Kg->value,
            'reorder_level' => '50.000',
        ]);
        $lowStock = Item::factory()->create([
            'name_en' => 'Vitamin B',
            'unit' => ItemUnit::Ml->value,
            'reorder_level' => '10.000',
        ]);

        $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchased_on' => now()->toDateString(),
            'items' => [['item_id' => $inStock->id, 'quantity' => '100', 'unit_price' => '50']],
        ])->assertRedirect();

        $purchase = Purchase::query()->orderByDesc('id')->firstOrFail();
        app(ItemStockService::class)->consume($inStock, '20.000', now()->toDateString(), $purchase);

        $response = $this->actingAs($owner)->get('/stock');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Stock/Index')
            ->where('title', __('admin.stock.title'))
            ->where('hint', __('admin.purchases.create_hint'))
            ->where('can.see_costs', true)
            ->where('labels.item', __('admin.stock.fields.item'))
            ->where('labels.average_cost', __('admin.stock.fields.average_cost'))
            ->where('labels.low_stock', __('admin.stock.low_stock'))
            ->where('labels.in_stock', __('admin.stock.in_stock'))
            ->has('records.data', 2)
            ->where('records.total', 2)
            ->where('records.data.0.name', 'Layer feed')
            ->where('records.data.0.quantity', '80.000')
            ->where('records.data.0.average_cost', '50.0000')
            ->where('records.data.0.is_low', false)
            ->where('records.data.1.name', 'Vitamin B')
            ->where('records.data.1.quantity', '0.000')
            ->where('records.data.1.average_cost', '0.0000')
            ->where('records.data.1.is_low', true)
            ->missing('items')
            ->missing('snapshots')
        );

        $response->assertSee('Layer feed')
            ->assertSee('80.000')
            ->assertSee('50.0000')
            ->assertSee('Vitamin B')
            ->assertSee('In stock')
            ->assertSee('Low stock');
    }

    public function test_average_cost_is_hidden_from_roles_without_profit_permission(): void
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

        $ownerView = $this->actingAs($owner)->get('/stock');
        $ownerView->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Stock/Index')
            ->where('can.see_costs', true)
            ->where('labels.average_cost', __('admin.stock.fields.average_cost'))
            ->where('records.data.0.average_cost', '50.0000')
        );
        $ownerView->assertSee('50.0000');

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $response = $this->actingAs($user)->get('/stock');

            $response->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('can.see_costs', false)
                ->missing('labels.average_cost')
                ->missing('records.data.0.average_cost')
                ->where('records.data.0.name', 'Layer feed')
                ->where('records.data.0.quantity', '100.000')
            );
            $response->assertSee('Layer feed');
            $response->assertSee('100.000');
            $response->assertDontSee('50.0000');
            $response->assertDontSee('Average cost');
        }
    }

    public function test_stock_overview_shows_an_empty_state_when_no_items_exist(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->get('/stock')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('records.data', [])
                ->where('labels.empty', 'No items found. Add items under Master data first.')
            );
    }
}
