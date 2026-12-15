<?php

namespace Tests\Feature\M2;

use App\Models\Breed;
use App\Models\Product;
use App\Models\Species;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_bangladeshi_species_breeds_and_products(): void
    {
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(5, Species::query()->count());
        $this->assertSame(15, Breed::query()->count());
        $this->assertSame(6, Product::query()->count());

        $this->assertDatabaseHas('breeds', ['name_en' => 'Rui']);
        $this->assertDatabaseHas('breeds', ['name_en' => 'Sonali']);
        $this->assertDatabaseHas('breeds', ['name_en' => 'Khaki Campbell']);
        $this->assertDatabaseHas('breeds', ['name_en' => 'Black Bengal']);

        $fish = Species::query()->where('name_en', 'Fish')->firstOrFail();
        $this->assertSame('fish', $fish->category->value);
        $this->assertSame('pond_cycle', $fish->tracking_mode->value);
        $this->assertSame(5, $fish->breeds()->count());

        $egg = Product::query()->where('name_en', 'Egg')->firstOrFail();
        $this->assertSame('egg', $egg->kind->value);
        $this->assertSame('lot', $egg->stock_mode->value);
        $this->assertSame('12.00', $egg->default_price);
        $this->assertSame([
            ['unit' => 'hali', 'factor' => '4'],
            ['unit' => 'dozen', 'factor' => '12'],
        ], $egg->unit_options);

        $this->assertDatabaseHas('products', ['name_en' => 'Cow', 'stock_mode' => 'direct']);
    }

    public function test_the_seeder_is_idempotent(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(5, Species::query()->count());
        $this->assertSame(15, Breed::query()->count());
        $this->assertSame(6, Product::query()->count());
    }
}
