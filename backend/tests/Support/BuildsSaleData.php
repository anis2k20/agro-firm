<?php

namespace Tests\Support;

use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Enums\UnitEventType;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\UnitEvent;

trait BuildsSaleData
{
    /**
     * @param  list<array{unit: string, factor: string}>|null  $unitOptions
     */
    protected function lotProduct(
        string $nameEn = 'Egg',
        ProductKind $kind = ProductKind::Egg,
        BaseUnit $baseUnit = BaseUnit::Piece,
        ?array $unitOptions = null,
        string $defaultPrice = '12.00',
    ): Product {
        return Product::factory()->create([
            'name_en' => $nameEn,
            'name_bn' => $nameEn,
            'kind' => $kind->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => $baseUnit->value,
            'unit_options' => $unitOptions,
            'default_price' => $defaultPrice,
            'is_active' => true,
        ]);
    }

    protected function directProduct(
        string $nameEn = 'Live bird',
        ProductKind $kind = ProductKind::Bird,
        string $defaultPrice = '500.00',
    ): Product {
        return Product::factory()->create([
            'name_en' => $nameEn,
            'name_bn' => $nameEn,
            'kind' => $kind->value,
            'stock_mode' => StockMode::Direct->value,
            'base_unit' => BaseUnit::Head->value,
            'unit_options' => null,
            'default_price' => $defaultPrice,
            'is_active' => true,
        ]);
    }

    protected function lot(
        Product $product,
        LivestockUnit $unit,
        string $quantity,
        string $producedOn,
    ): ProductLot {
        return ProductLot::factory()->create([
            'product_id' => $product->getKey(),
            'livestock_unit_id' => $unit->getKey(),
            'production_id' => null,
            'produced_on' => $producedOn,
            'quantity_in' => $quantity,
            'quantity_remaining' => $quantity,
        ]);
    }

    protected function stockUnit(LivestockUnit $unit, string $quantity): UnitEvent
    {
        return UnitEvent::factory()->create([
            'livestock_unit_id' => $unit->getKey(),
            'type' => UnitEventType::Purchase->value,
            'quantity' => $quantity,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function salePayload(array $items, array $overrides = []): array
    {
        return array_merge([
            'sold_on' => now()->toDateString(),
            'discount_type' => 'none',
            'discount_value' => '0',
            'confirm_withdrawal' => '0',
            'items' => $items,
            'payments' => [],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function saleItemPayload(
        Product $product,
        string $enteredUnit,
        string $enteredQty,
        string $unitPrice,
        array $overrides = [],
    ): array {
        return array_merge([
            'product_id' => $product->getKey(),
            'entered_unit' => $enteredUnit,
            'entered_qty' => $enteredQty,
            'unit_price' => $unitPrice,
            'line_discount_type' => 'none',
            'line_discount_value' => '0',
        ], $overrides);
    }

    /**
     * @return array<string, string>
     */
    protected function salePaymentPayload(string $method, string $amount): array
    {
        return [
            'method' => $method,
            'amount' => $amount,
        ];
    }
}
