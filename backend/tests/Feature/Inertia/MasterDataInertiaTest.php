<?php

namespace Tests\Feature\Inertia;

use App\Models\Breed;
use App\Models\Item;
use App\Models\Pond;
use App\Models\Product;
use App\Models\Shed;
use App\Models\Species;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class MasterDataInertiaTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    public function test_owner_sees_sheds_index_as_inertia_component_with_whitelisted_rows(): void
    {
        $owner = $this->userWithRole('owner');
        $shed = Shed::factory()->create([
            'name' => 'North Coop',
            'species_category' => 'poultry',
            'capacity' => 500,
            'notes' => 'Internal shed note',
        ]);

        $response = $this->actingAs($owner)->get(route('sheds.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Sheds/Index')
            ->where('title', __('admin.master.sheds.title'))
            ->where('filters.q', '')
            ->where('can', ['create' => true, 'update' => true, 'delete' => true])
            ->where('urls.index', route('sheds.index'))
            ->where('urls.create', route('sheds.create'))
            ->has('columns', 3)
            ->has('records.data', 1)
            ->where('records.data.0.id', $shed->id)
            ->where('records.data.0.name', 'North Coop')
            ->where('records.data.0.species_category', 'poultry')
            ->where('records.data.0.capacity', 500)
            ->where('records.data.0.edit_url', route('sheds.edit', $shed))
            ->where('records.data.0.destroy_url', route('sheds.destroy', $shed))
            ->where('enumLabels.poultry', __('admin.enums.poultry'))
            ->missing('records.data.0.notes')
            ->missing('records.data.0.created_by')
            ->missing('records.data.0.unit_cost')
            ->missing('records.data.0.password')
            ->missing('records.data.0.remember_token')
            ->missing('canCreate')
            ->missing('canEdit')
            ->missing('canDelete')
            ->missing('search')
        );

        $response->assertDontSee('Internal shed note')
            ->assertDontSee('created_by')
            ->assertDontSee('unit_cost');
    }

    public function test_owner_sees_ponds_index_as_inertia_component_with_whitelisted_rows(): void
    {
        $owner = $this->userWithRole('owner');
        $pond = Pond::factory()->create([
            'name' => 'East Pond',
            'area_decimal' => '12.50',
            'depth_ft' => '5.00',
            'is_active' => true,
            'notes' => 'Internal pond note',
        ]);

        $response = $this->actingAs($owner)->get(route('ponds.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Ponds/Index')
            ->where('title', __('admin.master.ponds.title'))
            ->where('can', ['create' => true, 'update' => true, 'delete' => true])
            ->where('urls.index', route('ponds.index'))
            ->where('urls.create', route('ponds.create'))
            ->has('columns', 4)
            ->has('records.data', 1)
            ->where('records.data.0.id', $pond->id)
            ->where('records.data.0.name', 'East Pond')
            ->where('records.data.0.area_decimal', '12.50')
            ->where('records.data.0.depth_ft', '5.00')
            ->where('records.data.0.is_active', true)
            ->where('records.data.0.edit_url', route('ponds.edit', $pond))
            ->where('records.data.0.destroy_url', route('ponds.destroy', $pond))
            ->missing('records.data.0.notes')
            ->missing('records.data.0.created_by')
            ->missing('records.data.0.unit_cost')
            ->missing('canCreate')
        );

        $response->assertDontSee('Internal pond note')
            ->assertDontSee('created_by')
            ->assertDontSee('unit_cost');
    }

    public function test_cashier_and_worker_index_props_exclude_notes_and_internal_fields(): void
    {
        Shed::factory()->create([
            'name' => 'North Coop',
            'species_category' => 'poultry',
            'capacity' => 500,
            'notes' => 'Internal shed note',
        ]);
        Pond::factory()->create([
            'name' => 'East Pond',
            'area_decimal' => '12.50',
            'depth_ft' => '5.00',
            'is_active' => true,
            'notes' => 'Internal pond note',
        ]);

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $sheds = $this->actingAs($user)->get(route('sheds.index'));

            $sheds->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Sheds/Index')
                ->where('can', ['create' => false, 'update' => false, 'delete' => false])
                ->has('records.data', 1)
                ->where('records.data.0.name', 'North Coop')
                ->missing('records.data.0.notes')
                ->missing('records.data.0.edit_url')
                ->missing('records.data.0.destroy_url')
                ->missing('records.data.0.created_by')
                ->missing('records.data.0.unit_cost')
                ->missing('records.data.0.total_cost')
                ->missing('records.data.0.average_cost')
                ->missing('records.data.0.profit')
                ->missing('records.data.0.margin')
            );

            $sheds->assertDontSee('Internal shed note')
                ->assertDontSee('created_by')
                ->assertDontSee('unit_cost')
                ->assertDontSee('average_cost')
                ->assertDontSee('two_factor_secret')
                ->assertDontSee('remember_token');

            $ponds = $this->actingAs($user)->get(route('ponds.index'));

            $ponds->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Ponds/Index')
                ->where('can', ['create' => false, 'update' => false, 'delete' => false])
                ->has('records.data', 1)
                ->where('records.data.0.name', 'East Pond')
                ->where('records.data.0.is_active', true)
                ->missing('records.data.0.notes')
                ->missing('records.data.0.edit_url')
                ->missing('records.data.0.destroy_url')
                ->missing('records.data.0.created_by')
                ->missing('records.data.0.unit_cost')
                ->missing('records.data.0.profit')
            );

            $ponds->assertDontSee('Internal pond note')
                ->assertDontSee('created_by')
                ->assertDontSee('unit_cost')
                ->assertDontSee('two_factor_secret');
        }
    }

    public function test_owner_and_manager_edit_pages_render_inertia_with_fields_and_resource(): void
    {
        $shed = Shed::factory()->create([
            'name' => 'North Coop',
            'species_category' => 'poultry',
            'capacity' => 500,
            'notes' => 'Internal shed note',
        ]);
        $pond = Pond::factory()->create([
            'name' => 'East Pond',
            'area_decimal' => '12.50',
            'depth_ft' => '5.00',
            'is_active' => true,
            'notes' => 'Internal pond note',
        ]);

        foreach (['owner', 'manager'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('sheds.edit', $shed))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Sheds/Edit')
                    ->where('title', __('admin.master.sheds.edit'))
                    ->where('record.id', $shed->id)
                    ->where('record.name', 'North Coop')
                    ->where('record.species_category', 'poultry')
                    ->where('record.capacity', 500)
                    ->where('record.notes', 'Internal shed note')
                    ->has('fields', 4)
                    ->where('fields.0.name', 'name')
                    ->where('fields.0.required', true)
                    ->where('fields.1.name', 'species_category')
                    ->where('fields.1.type', 'select')
                    ->has('fields.1.options', 5)
                    ->where('urls.update', route('sheds.update', $shed))
                    ->where('urls.index', route('sheds.index'))
                    ->where('labels.save', __('admin.common.save'))
                );

            $this->actingAs($user)->get(route('ponds.edit', $pond))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Ponds/Edit')
                    ->where('title', __('admin.master.ponds.edit'))
                    ->where('record.id', $pond->id)
                    ->where('record.name', 'East Pond')
                    ->where('record.area_decimal', '12.50')
                    ->where('record.depth_ft', '5.00')
                    ->where('record.is_active', true)
                    ->where('record.notes', 'Internal pond note')
                    ->has('fields', 5)
                    ->where('fields.0.name', 'name')
                    ->where('fields.3.name', 'is_active')
                    ->where('fields.3.type', 'checkbox')
                    ->where('urls.update', route('ponds.update', $pond))
                    ->where('urls.index', route('ponds.index'))
                );
        }
    }

    public function test_cashier_and_worker_cannot_open_shed_or_pond_edit_pages(): void
    {
        $shed = Shed::factory()->create();
        $pond = Pond::factory()->create();

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('sheds.edit', $shed))->assertForbidden();
            $this->actingAs($user)->put(route('sheds.update', $shed), [])->assertForbidden();
            $this->actingAs($user)->delete(route('sheds.destroy', $shed))->assertForbidden();
            $this->actingAs($user)->get(route('ponds.edit', $pond))->assertForbidden();
            $this->actingAs($user)->put(route('ponds.update', $pond), [])->assertForbidden();
            $this->actingAs($user)->delete(route('ponds.destroy', $pond))->assertForbidden();
        }
    }

    public function test_missing_shed_or_pond_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get('/sheds/999999/edit')->assertNotFound();
        $this->actingAs($owner)->put('/sheds/999999', ['name' => 'Ghost'])->assertNotFound();
        $this->actingAs($owner)->delete('/sheds/999999')->assertNotFound();
        $this->actingAs($owner)->get('/ponds/999999/edit')->assertNotFound();
        $this->actingAs($owner)->put('/ponds/999999', ['name' => 'Ghost'])->assertNotFound();
        $this->actingAs($owner)->delete('/ponds/999999')->assertNotFound();
    }

    public function test_validation_errors_are_shared_back_to_the_edit_page(): void
    {
        $owner = $this->userWithRole('owner');
        $shed = Shed::factory()->create();
        $pond = Pond::factory()->create();

        $this->actingAs($owner)
            ->from(route('sheds.edit', $shed))
            ->put(route('sheds.update', $shed), [
                'name' => '',
                'species_category' => 'birds',
                'capacity' => -1,
                'notes' => str_repeat('a', 2001),
            ])
            ->assertRedirect(route('sheds.edit', $shed));

        $this->actingAs($owner)->get(route('sheds.edit', $shed))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sheds/Edit')
                ->has('errors')
                ->has('errors.name')
                ->has('errors.species_category')
                ->has('errors.capacity')
                ->has('errors.notes')
            );

        $this->actingAs($owner)
            ->from(route('ponds.edit', $pond))
            ->put(route('ponds.update', $pond), [
                'name' => 'Pond',
                'area_decimal' => '-1',
                'depth_ft' => '1000',
                'is_active' => '1',
            ])
            ->assertRedirect(route('ponds.edit', $pond));

        $this->actingAs($owner)->get(route('ponds.edit', $pond))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ponds/Edit')
                ->has('errors')
                ->has('errors.area_decimal')
                ->has('errors.depth_ft')
            );
    }

    public function test_shed_search_and_pagination_preserve_the_query_string(): void
    {
        $owner = $this->userWithRole('owner');

        foreach (range(1, 16) as $i) {
            Shed::factory()->create(['name' => sprintf('Layer Coop %02d', $i)]);
        }
        Shed::factory()->create(['name' => 'Dairy Barn']);

        $this->actingAs($owner)->get(route('sheds.index', ['q' => 'Layer Coop']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sheds/Index')
                ->where('filters.q', 'Layer Coop')
                ->has('records.data', 15)
                ->where('records.total', 16)
                ->where('records.last_page', 2)
                ->where('records.next_page_url', fn (string $url): bool => str_contains($url, 'q=Layer')
                    && str_contains($url, 'page=2'))
            );
    }

    public function test_update_redirects_with_success_flash_prop(): void
    {
        $owner = $this->userWithRole('owner');
        $shed = Shed::factory()->create();

        $this->actingAs($owner)->put(route('sheds.update', $shed), [
            'name' => 'Renamed Shed',
            'species_category' => '',
            'capacity' => '',
            'notes' => '',
        ])
            ->assertRedirect(route('sheds.index'))
            ->assertSessionHas('status', __('admin.messages.record_updated'));

        $this->actingAs($owner)->get(route('sheds.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sheds/Index')
                ->where('flash.success', __('admin.messages.record_updated'))
                ->has('records.data', 1)
                ->where('records.data.0.name', 'Renamed Shed')
            );
    }

    public function test_delete_redirects_with_success_flash_prop(): void
    {
        $owner = $this->userWithRole('owner');
        $pond = Pond::factory()->create();

        $this->actingAs($owner)->delete(route('ponds.destroy', $pond))
            ->assertRedirect(route('ponds.index'))
            ->assertSessionHas('status', __('admin.messages.record_deleted'));

        $this->assertDatabaseMissing('ponds', ['id' => $pond->id]);

        $this->actingAs($owner)->get(route('ponds.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ponds/Index')
                ->where('flash.success', __('admin.messages.record_deleted'))
                ->has('records.data', 0)
                ->where('records.total', 0)
            );
    }

    /**
     * @return array<string, array{string, string, int, string}>
     */
    public static function masterDataModules(): array
    {
        return [
            'species' => ['species', 'Species', 4, 'name_en'],
            'breeds' => ['breeds', 'Breeds', 3, 'name_en'],
            'sheds' => ['sheds', 'Sheds', 4, 'name'],
            'ponds' => ['ponds', 'Ponds', 5, 'name'],
            'suppliers' => ['suppliers', 'Suppliers', 4, 'name'],
            'items' => ['items', 'Items', 7, 'name_en'],
            'products' => ['products', 'Products', 9, 'name_en'],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('masterDataModules')]
    public function test_every_master_data_create_page_renders_inertia_with_store_url_and_fields(string $path, string $component, int $fieldCount, string $requiredField): void
    {
        $owner = $this->userWithRole('owner');

        if ($path === 'breeds') {
            Species::factory()->create();
        }

        $this->actingAs($owner)->get('/'.$path.'/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component($component.'/Create')
                ->where('urls.store', route($path.'.store'))
                ->where('urls.index', route($path.'.index'))
                ->has('fields', $fieldCount)
                ->where('labels.save', __('admin.common.save'))
                ->missing('record.id')
                ->missing('record.created_by')
                ->missing('record.password')
                ->missing('record.remember_token')
                ->missing('record.two_factor_secret')
                ->missing('can')
            );
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('masterDataModules')]
    public function test_every_master_data_create_validation_error_is_shared_back_to_the_form(string $path, string $component, int $fieldCount, string $requiredField): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from('/'.$path.'/create')
            ->post('/'.$path, [])
            ->assertRedirect('/'.$path.'/create');

        $this->actingAs($owner)->get('/'.$path.'/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component($component.'/Create')
                ->has('errors')
                ->has('errors.'.$requiredField)
            );
    }

    public function test_species_index_and_edit_render_whitelisted_props_and_enum_labels(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create([
            'name_bn' => 'মাছ',
            'name_en' => 'Fish',
            'category' => 'fish',
            'tracking_mode' => 'pond_cycle',
        ]);

        $this->actingAs($owner)->get(route('species.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Species/Index')
                ->where('title', __('admin.master.species.title'))
                ->where('enumLabels.fish', __('admin.enums.fish'))
                ->where('enumLabels.pond_cycle', __('admin.enums.pond_cycle'))
                ->has('records.data', 1)
                ->where('records.data.0.id', $species->id)
                ->where('records.data.0.name_bn', 'মাছ')
                ->where('records.data.0.name_en', 'Fish')
                ->where('records.data.0.category', 'fish')
                ->where('records.data.0.tracking_mode', 'pond_cycle')
                ->where('records.data.0.edit_url', route('species.edit', $species))
                ->where('records.data.0.destroy_url', route('species.destroy', $species))
                ->missing('records.data.0.created_by')
                ->missing('records.data.0.unit_cost')
                ->missing('records.data.0.password')
            );

        $this->actingAs($owner)->get(route('species.edit', $species))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Species/Edit')
                ->where('title', __('admin.master.species.edit'))
                ->where('record.id', $species->id)
                ->where('record.name_bn', 'মাছ')
                ->where('record.name_en', 'Fish')
                ->where('record.category', 'fish')
                ->where('record.tracking_mode', 'pond_cycle')
                ->where('urls.update', route('species.update', $species))
                ->where('urls.index', route('species.index'))
                ->has('fields', 4)
                ->where('fields.2.options.fish', __('admin.enums.fish'))
                ->missing('record.created_by')
                ->missing('record.unit_cost')
            );
    }

    public function test_breeds_index_resolves_related_species_and_edit_whitelists_resource(): void
    {
        $owner = $this->userWithRole('owner');
        $species = Species::factory()->create(['name_en' => 'Cattle']);
        $breed = Breed::factory()->for($species)->create([
            'name_bn' => 'গরু',
            'name_en' => 'Local Cow',
        ]);

        $this->actingAs($owner)->get(route('breeds.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Breeds/Index')
                ->where('title', __('admin.master.breeds.title'))
                ->has('records.data', 1)
                ->where('records.data.0.id', $breed->id)
                ->where('records.data.0.name_en', 'Local Cow')
                ->where('records.data.0.name_bn', 'গরু')
                ->where('records.data.0', fn ($row): bool => ($row['species.name_en'] ?? null) === 'Cattle')
                ->missing('records.data.0.species_id')
                ->missing('records.data.0.created_by')
            );

        $this->actingAs($owner)->get(route('breeds.edit', $breed))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Breeds/Edit')
                ->where('title', __('admin.master.breeds.edit'))
                ->where('record.id', $breed->id)
                ->where('record.species_id', $species->id)
                ->where('record.name_bn', 'গরু')
                ->where('record.name_en', 'Local Cow')
                ->where('urls.update', route('breeds.update', $breed))
                ->has('fields', 3)
                ->where('fields.0.name', 'species_id')
                ->where('fields.0.options', fn ($options): bool => $options->keys()->map(fn ($key): string => (string) $key)->contains((string) $species->id))
                ->missing('record.created_by')
            );
    }

    public function test_suppliers_index_excludes_notes_and_edit_includes_form_fields_only(): void
    {
        $owner = $this->userWithRole('owner');
        $supplier = Supplier::factory()->create([
            'name' => 'Agro Feeds',
            'phone' => '01711111111',
            'address' => 'Dhaka',
            'notes' => 'Internal supplier note',
        ]);

        $response = $this->actingAs($owner)->get(route('suppliers.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Suppliers/Index')
            ->where('title', __('admin.master.suppliers.title'))
            ->has('records.data', 1)
            ->where('records.data.0.id', $supplier->id)
            ->where('records.data.0.name', 'Agro Feeds')
            ->where('records.data.0.phone', '01711111111')
            ->where('records.data.0.address', 'Dhaka')
            ->missing('records.data.0.notes')
            ->missing('records.data.0.created_by')
        );

        $response->assertDontSee('Internal supplier note');

        $this->actingAs($owner)->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Suppliers/Edit')
                ->where('record.id', $supplier->id)
                ->where('record.name', 'Agro Feeds')
                ->where('record.phone', '01711111111')
                ->where('record.address', 'Dhaka')
                ->where('record.notes', 'Internal supplier note')
                ->has('fields', 4)
                ->where('fields.1.type', 'tel')
                ->missing('record.created_by')
            );
    }

    public function test_items_index_and_edit_render_enum_labels_and_whitelisted_values(): void
    {
        $owner = $this->userWithRole('owner');
        $item = Item::factory()->create([
            'type' => 'feed',
            'name_bn' => 'খাদ্য',
            'name_en' => 'Feed',
            'unit' => 'kg',
            'reorder_level' => '10.000',
            'default_withdrawal_days' => 5,
            'is_active' => false,
        ]);

        $this->actingAs($owner)->get(route('items.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Items/Index')
                ->where('enumLabels.feed', __('admin.enums.feed'))
                ->where('enumLabels.kg', __('admin.enums.kg'))
                ->has('records.data', 1)
                ->where('records.data.0.id', $item->id)
                ->where('records.data.0.name_en', 'Feed')
                ->where('records.data.0.type', 'feed')
                ->where('records.data.0.unit', 'kg')
                ->where('records.data.0.reorder_level', '10.000')
                ->where('records.data.0.is_active', false)
                ->missing('records.data.0.name_bn')
                ->missing('records.data.0.default_withdrawal_days')
                ->missing('records.data.0.created_by')
            );

        $this->actingAs($owner)->get(route('items.edit', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Items/Edit')
                ->where('record.id', $item->id)
                ->where('record.type', 'feed')
                ->where('record.name_bn', 'খাদ্য')
                ->where('record.name_en', 'Feed')
                ->where('record.unit', 'kg')
                ->where('record.reorder_level', '10.000')
                ->where('record.default_withdrawal_days', 5)
                ->where('record.is_active', false)
                ->where('urls.update', route('items.update', $item))
                ->has('fields', 7)
                ->where('fields.4.default', '0.000')
                ->where('fields.5.default', 0)
                ->missing('record.created_by')
            );
    }

    public function test_products_index_edit_and_create_whitelist_fields_and_serialize_unit_options(): void
    {
        $this->assertSame('গরু', __('admin.enums.cow', [], 'bn'));

        $owner = $this->userWithRole('owner');
        $product = Product::factory()->create([
            'name_bn' => 'ডিম',
            'name_en' => 'Egg',
            'kind' => 'egg',
            'stock_mode' => 'lot',
            'base_unit' => 'piece',
            'unit_options' => [
                ['unit' => 'hali', 'factor' => '4'],
                ['unit' => 'dozen', 'factor' => '12'],
            ],
            'default_price' => '12.50',
            'portal_visibility' => 'quantity',
            'is_active' => true,
        ]);

        $this->actingAs($owner)->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Index')
                ->where('enumLabels.egg', __('admin.enums.egg'))
                ->where('enumLabels.cow', 'Cow')
                ->where('enumLabels.lot', __('admin.enums.lot'))
                ->where('enumLabels.piece', __('admin.enums.piece'))
                ->where('enumLabels.quantity', __('admin.enums.quantity'))
                ->has('records.data', 1)
                ->where('records.data.0.id', $product->id)
                ->where('records.data.0.name_en', 'Egg')
                ->where('records.data.0.kind', 'egg')
                ->where('records.data.0.stock_mode', 'lot')
                ->where('records.data.0.base_unit', 'piece')
                ->where('records.data.0.default_price', '12.50')
                ->where('records.data.0.portal_visibility', 'quantity')
                ->missing('records.data.0.unit_options')
                ->missing('records.data.0.name_bn')
                ->missing('records.data.0.cost')
                ->missing('records.data.0.unit_cost')
                ->missing('records.data.0.total_cost')
                ->missing('records.data.0.average_cost')
                ->missing('records.data.0.profit')
                ->missing('records.data.0.margin')
                ->missing('records.data.0.created_by')
            );

        $this->actingAs($owner)->get(route('products.edit', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Edit')
                ->where('title', __('admin.master.products.edit'))
                ->where('record.id', $product->id)
                ->where('record.name_bn', 'ডিম')
                ->where('record.name_en', 'Egg')
                ->where('record.kind', 'egg')
                ->where('record.stock_mode', 'lot')
                ->where('record.base_unit', 'piece')
                ->where('record.unit_options', "hali,4\ndozen,12")
                ->where('record.default_price', '12.50')
                ->where('record.portal_visibility', 'quantity')
                ->where('record.is_active', true)
                ->where('urls.update', route('products.update', $product))
                ->where('urls.index', route('products.index'))
                ->has('fields', 9)
                ->where('fields.5.name', 'unit_options')
                ->where('fields.5.type', 'pairs')
                ->where('fields.5.placeholder', __('admin.master.products.unit_options_example'))
                ->missing('record.cost')
                ->missing('record.created_by')
            );

        $this->actingAs($owner)->get(route('products.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Create')
                ->where('urls.store', route('products.store'))
                ->where('record.portal_visibility', 'availability')
                ->where('record.is_active', true)
                ->where('record.unit_options', '')
                ->missing('record.id')
            );
    }

    public function test_create_defaults_match_legacy_form_defaults(): void
    {
        $owner = $this->userWithRole('owner');
        Species::factory()->create();

        $this->actingAs($owner)->get(route('species.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Species/Create')
                ->where('record.category', 'fish')
                ->where('record.tracking_mode', 'batch')
            );

        $this->actingAs($owner)->get(route('ponds.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ponds/Create')
                ->where('record.is_active', true)
            );

        $this->actingAs($owner)->get(route('items.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Items/Create')
                ->where('record.reorder_level', '0.000')
                ->where('record.default_withdrawal_days', 0)
                ->where('record.is_active', true)
            );
    }

    public function test_product_unit_option_nested_validation_errors_are_shared_back(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'name_bn' => 'ডিম',
                'name_en' => 'Egg',
                'kind' => 'egg',
                'stock_mode' => 'lot',
                'base_unit' => 'piece',
                'unit_options' => "hali,4\nbadline",
                'default_price' => '12.50',
                'portal_visibility' => 'quantity',
                'is_active' => '1',
            ])
            ->assertRedirect(route('products.create'));

        $this->actingAs($owner)->get(route('products.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Create')
                ->has('errors')
                ->where('errors', fn ($errors): bool => str_contains((string) json_encode($errors), 'unit_options.1.factor'))
            );
    }

    public function test_missing_records_return_not_found_for_every_master_data_module(): void
    {
        $owner = $this->userWithRole('owner');

        foreach (['species', 'breeds', 'sheds', 'ponds', 'suppliers', 'items', 'products'] as $path) {
            $this->actingAs($owner)->get('/'.$path.'/999999/edit')->assertNotFound();
            $this->actingAs($owner)->delete('/'.$path.'/999999')->assertNotFound();
        }
    }
}
