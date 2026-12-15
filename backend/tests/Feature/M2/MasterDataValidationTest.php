<?php

namespace Tests\Feature\M2;

use App\Models\Breed;
use App\Models\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class MasterDataValidationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_species_requires_valid_fields(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->post('/species', ['category' => 'bird', 'tracking_mode' => 'unknown'])
            ->assertSessionHasErrors(['name_bn', 'name_en', 'category', 'tracking_mode']);
    }

    public function test_breed_requires_an_existing_species(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->post('/breeds', ['species_id' => 999999, 'name_bn' => '', 'name_en' => ''])
            ->assertSessionHasErrors(['species_id', 'name_bn', 'name_en']);
    }

    public function test_shed_rejects_invalid_capacity_and_category(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/sheds', [
            'name' => '',
            'species_category' => 'birds',
            'capacity' => -1,
            'notes' => str_repeat('a', 2001),
        ])->assertSessionHasErrors(['name', 'species_category', 'capacity', 'notes']);
    }

    public function test_pond_rejects_negative_and_out_of_range_numbers(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/ponds', [
            'name' => 'Pond',
            'area_decimal' => '-1',
            'depth_ft' => '1000',
            'is_active' => '1',
        ])->assertSessionHasErrors(['area_decimal', 'depth_ft']);
    }

    public function test_supplier_rejects_invalid_phone_and_long_name(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/suppliers', [
            'name' => str_repeat('a', 151),
            'phone' => 'call-me-maybe',
        ])->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_item_rejects_invalid_enums_and_ranges(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/items', [
            'type' => 'sand',
            'name_bn' => 'খাদ্য',
            'name_en' => 'Feed',
            'unit' => 'litre',
            'reorder_level' => '-5',
            'default_withdrawal_days' => 400,
            'is_active' => '1',
        ])->assertSessionHasErrors(['type', 'unit', 'reorder_level', 'default_withdrawal_days']);
    }

    public function test_product_rejects_invalid_enums_price_and_unit_options(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post('/products', [
            'name_bn' => 'ডিম',
            'name_en' => 'Egg',
            'kind' => 'chicken',
            'stock_mode' => 'warehouse',
            'base_unit' => 'box',
            'unit_options' => 'hali,0',
            'default_price' => '12.345',
            'portal_visibility' => 'public',
            'is_active' => '1',
        ])->assertSessionHasErrors([
            'kind',
            'stock_mode',
            'base_unit',
            'unit_options.0.factor',
            'default_price',
            'portal_visibility',
        ]);
    }

    public function test_update_validation_rejects_invalid_values(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create();

        $this->actingAs($owner)->put('/species/'.$species->id, [
            'name_bn' => '',
            'name_en' => '',
            'category' => 'fish',
            'tracking_mode' => 'batch',
        ])->assertSessionHasErrors(['name_bn', 'name_en']);

        $breed = Breed::factory()->create();

        $this->actingAs($owner)->put('/breeds/'.$breed->id, [
            'species_id' => 'not-a-number',
            'name_bn' => 'জাত',
            'name_en' => 'Breed',
        ])->assertSessionHasErrors(['species_id']);
    }
}
