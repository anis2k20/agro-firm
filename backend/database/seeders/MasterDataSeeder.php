<?php

namespace Database\Seeders;

use App\Enums\BaseUnit;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\SpeciesCategory;
use App\Enums\StockMode;
use App\Enums\TrackingMode;
use App\Models\Breed;
use App\Models\Product;
use App\Models\Species;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSpeciesAndBreeds();
        $this->seedProducts();
    }

    private function seedSpeciesAndBreeds(): void
    {
        $species = [
            [
                'name_en' => 'Fish',
                'name_bn' => 'মাছ',
                'category' => SpeciesCategory::Fish,
                'tracking_mode' => TrackingMode::PondCycle,
                'breeds' => [
                    ['name_en' => 'Rui', 'name_bn' => 'রুই'],
                    ['name_en' => 'Katla', 'name_bn' => 'কাতলা'],
                    ['name_en' => 'Tilapia', 'name_bn' => 'তেলাপিয়া'],
                    ['name_en' => 'Pangas', 'name_bn' => 'পাঙ্গাস'],
                    ['name_en' => 'Mrigal', 'name_bn' => 'মৃগেল'],
                ],
            ],
            [
                'name_en' => 'Chicken',
                'name_bn' => 'মুরগি',
                'category' => SpeciesCategory::Poultry,
                'tracking_mode' => TrackingMode::Batch,
                'breeds' => [
                    ['name_en' => 'Sonali', 'name_bn' => 'সোনালি'],
                    ['name_en' => 'Broiler', 'name_bn' => 'ব্রয়লার'],
                    ['name_en' => 'Layer', 'name_bn' => 'লেয়ার'],
                ],
            ],
            [
                'name_en' => 'Duck',
                'name_bn' => 'হাঁস',
                'category' => SpeciesCategory::Waterfowl,
                'tracking_mode' => TrackingMode::Batch,
                'breeds' => [
                    ['name_en' => 'Khaki Campbell', 'name_bn' => 'খাকি ক্যাম্পবেল'],
                    ['name_en' => 'Pati', 'name_bn' => 'পাতি হাঁস'],
                ],
            ],
            [
                'name_en' => 'Goat',
                'name_bn' => 'ছাগল',
                'category' => SpeciesCategory::Goat,
                'tracking_mode' => TrackingMode::Individual,
                'breeds' => [
                    ['name_en' => 'Black Bengal', 'name_bn' => 'কালো বেঙ্গল'],
                    ['name_en' => 'Jamunapari', 'name_bn' => 'জামুনাপারি'],
                ],
            ],
            [
                'name_en' => 'Cattle',
                'name_bn' => 'গবাদি পশু',
                'category' => SpeciesCategory::Cattle,
                'tracking_mode' => TrackingMode::Individual,
                'breeds' => [
                    ['name_en' => 'Local', 'name_bn' => 'দেশি'],
                    ['name_en' => 'Crossbred', 'name_bn' => 'সংকর'],
                    ['name_en' => 'Sahiwal', 'name_bn' => 'সাহিওয়াল'],
                ],
            ],
        ];

        foreach ($species as $entry) {
            $breeds = $entry['breeds'];
            unset($entry['breeds']);

            $record = Species::query()->updateOrCreate(
                ['name_en' => $entry['name_en']],
                $entry,
            );

            foreach ($breeds as $breed) {
                Breed::query()->updateOrCreate(
                    ['species_id' => $record->id, 'name_en' => $breed['name_en']],
                    [
                        'name_bn' => $breed['name_bn'],
                        'name_en' => $breed['name_en'],
                    ],
                );
            }
        }
    }

    private function seedProducts(): void
    {
        $products = [
            [
                'name_en' => 'Egg',
                'name_bn' => 'ডিম',
                'kind' => ProductKind::Egg,
                'stock_mode' => StockMode::Lot,
                'base_unit' => BaseUnit::Piece,
                'unit_options' => [
                    ['unit' => 'hali', 'factor' => '4'],
                    ['unit' => 'dozen', 'factor' => '12'],
                ],
                'default_price' => '12.00',
                'portal_visibility' => PortalVisibility::Quantity,
            ],
            [
                'name_en' => 'Milk',
                'name_bn' => 'দুধ',
                'kind' => ProductKind::Milk,
                'stock_mode' => StockMode::Lot,
                'base_unit' => BaseUnit::Liter,
                'unit_options' => null,
                'default_price' => '80.00',
                'portal_visibility' => PortalVisibility::Quantity,
            ],
            [
                'name_en' => 'Live Bird',
                'name_bn' => 'জীবন্ত মুরগি',
                'kind' => ProductKind::Bird,
                'stock_mode' => StockMode::Direct,
                'base_unit' => BaseUnit::Head,
                'unit_options' => null,
                'default_price' => '350.00',
                'portal_visibility' => PortalVisibility::Availability,
            ],
            [
                'name_en' => 'Fish',
                'name_bn' => 'মাছ',
                'kind' => ProductKind::Fish,
                'stock_mode' => StockMode::Lot,
                'base_unit' => BaseUnit::Kg,
                'unit_options' => null,
                'default_price' => '250.00',
                'portal_visibility' => PortalVisibility::Quantity,
            ],
            [
                'name_en' => 'Goat',
                'name_bn' => 'ছাগল',
                'kind' => ProductKind::Goat,
                'stock_mode' => StockMode::Direct,
                'base_unit' => BaseUnit::Head,
                'unit_options' => null,
                'default_price' => '12000.00',
                'portal_visibility' => PortalVisibility::Availability,
            ],
            [
                'name_en' => 'Cow',
                'name_bn' => 'গরু',
                'kind' => ProductKind::Cow,
                'stock_mode' => StockMode::Direct,
                'base_unit' => BaseUnit::Head,
                'unit_options' => null,
                'default_price' => '90000.00',
                'portal_visibility' => PortalVisibility::Availability,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['name_en' => $product['name_en']],
                $product,
            );
        }
    }
}
