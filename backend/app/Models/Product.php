<?php

namespace App\Models;

use App\Enums\BaseUnit;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name_bn',
        'name_en',
        'kind',
        'stock_mode',
        'base_unit',
        'unit_options',
        'default_price',
        'portal_visibility',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ProductKind::class,
            'stock_mode' => StockMode::class,
            'base_unit' => BaseUnit::class,
            'unit_options' => 'array',
            'default_price' => 'decimal:2',
            'portal_visibility' => PortalVisibility::class,
            'is_active' => 'boolean',
        ];
    }
}
