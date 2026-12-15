<?php

namespace Tests\Feature\M2;

use App\Models\Breed;
use App\Models\Item;
use App\Models\Product;
use App\Models\Species;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_can_create_a_species_and_it_is_audited(): void
    {
        $owner = $this->userWithRole('owner');

        $response = $this->actingAs($owner)->post('/species', [
            'name_bn' => 'মাছ',
            'name_en' => 'Fish',
            'category' => 'fish',
            'tracking_mode' => 'pond_cycle',
        ]);

        $response->assertRedirect(route('species.index'));
        $response->assertSessionHas('status');

        $species = Species::query()->where('name_en', 'Fish')->firstOrFail();

        $this->assertSame('fish', $species->category->value);
        $this->assertSame('pond_cycle', $species->tracking_mode->value);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'species.created',
            'subject_type' => $species->getMorphClass(),
            'subject_id' => $species->id,
        ]);
    }

    public function test_manager_can_create_a_breed_for_a_species(): void
    {
        $manager = $this->userWithRole('manager');
        $species = Species::factory()->create();

        $response = $this->actingAs($manager)->post('/breeds', [
            'species_id' => $species->id,
            'name_bn' => 'রুই',
            'name_en' => 'Rui',
        ]);

        $response->assertRedirect(route('breeds.index'));

        $this->assertDatabaseHas('breeds', [
            'species_id' => $species->id,
            'name_en' => 'Rui',
        ]);
    }

    public function test_owner_can_create_shed_pond_and_supplier(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/sheds', [
            'name' => 'Shed A',
            'species_category' => 'poultry',
            'capacity' => 500,
            'notes' => 'Main shed',
        ])->assertRedirect(route('sheds.index'));

        $this->actingAs($owner)->post('/ponds', [
            'name' => 'Pond A',
            'area_decimal' => '25.5',
            'depth_ft' => '6',
            'is_active' => '1',
            'notes' => '',
        ])->assertRedirect(route('ponds.index'));

        $this->actingAs($owner)->post('/suppliers', [
            'name' => 'Agro Feeds',
            'phone' => '01711111111',
            'address' => 'Dhaka',
            'notes' => '',
        ])->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('sheds', ['name' => 'Shed A', 'capacity' => 500]);
        $this->assertDatabaseHas('ponds', ['name' => 'Pond A', 'area_decimal' => '25.50', 'depth_ft' => '6.00']);
        $this->assertDatabaseHas('suppliers', ['name' => 'Agro Feeds', 'phone' => '01711111111']);
    }

    public function test_item_defaults_and_values_are_saved(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/items', [
            'type' => 'feed',
            'name_bn' => 'খাদ্য',
            'name_en' => 'Feed',
            'unit' => 'kg',
            'reorder_level' => '10',
            'default_withdrawal_days' => 0,
            'is_active' => '1',
        ])->assertRedirect(route('items.index'));

        $item = Item::query()->where('name_en', 'Feed')->firstOrFail();

        $this->assertSame('feed', $item->type->value);
        $this->assertSame('kg', $item->unit->value);
        $this->assertSame('10.000', $item->reorder_level);
        $this->assertSame(0, $item->default_withdrawal_days);
        $this->assertTrue($item->is_active);
    }

    public function test_owner_can_update_a_species(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create(['name_en' => 'Old name']);

        $response = $this->actingAs($owner)->put('/species/'.$species->id, [
            'name_bn' => 'গরু',
            'name_en' => 'Cattle',
            'category' => 'cattle',
            'tracking_mode' => 'individual',
        ]);

        $response->assertRedirect(route('species.index'));

        $species->refresh();

        $this->assertSame('Cattle', $species->name_en);
        $this->assertSame('cattle', $species->category->value);

        $this->assertDatabaseHas('activity_log', [
            'event' => 'species.updated',
            'subject_id' => $species->id,
        ]);
    }

    public function test_owner_can_delete_an_unreferenced_supplier(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create();

        $this->actingAs($owner)
            ->delete('/suppliers/'.$supplier->id)
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('activity_log', ['event' => 'suppliers.deleted']);
    }

    public function test_species_delete_is_blocked_when_breeds_reference_it(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create();
        Breed::factory()->for($species)->create();

        $response = $this->actingAs($owner)->delete('/species/'.$species->id);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('species', ['id' => $species->id]);
    }

    public function test_product_unit_options_and_price_are_normalized(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/products', [
            'name_bn' => 'ডিম',
            'name_en' => 'Egg',
            'kind' => 'egg',
            'stock_mode' => 'lot',
            'base_unit' => 'piece',
            'unit_options' => "hali,4\ndozen,12",
            'default_price' => '12.5',
            'portal_visibility' => 'quantity',
            'is_active' => '1',
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name_en', 'Egg')->firstOrFail();

        $this->assertSame('12.50', $product->default_price);
        $this->assertSame([
            ['unit' => 'hali', 'factor' => '4'],
            ['unit' => 'dozen', 'factor' => '12'],
        ], $product->unit_options);
        $this->assertSame('quantity', $product->portal_visibility->value);
    }

    public function test_product_can_be_updated_with_empty_unit_options(): void
    {
        $owner = $this->userWithRole('owner');
        $product = Product::factory()->create([
            'unit_options' => [['unit' => 'hali', 'factor' => '4']],
        ]);

        $this->actingAs($owner)->put('/products/'.$product->id, [
            'name_bn' => 'দুধ',
            'name_en' => 'Milk',
            'kind' => 'milk',
            'stock_mode' => 'lot',
            'base_unit' => 'liter',
            'unit_options' => '',
            'default_price' => '80',
            'portal_visibility' => 'availability',
            'is_active' => '0',
        ])->assertRedirect(route('products.index'));

        $product->refresh();

        $this->assertNull($product->unit_options);
        $this->assertSame('80.00', $product->default_price);
        $this->assertFalse($product->is_active);
    }
}
