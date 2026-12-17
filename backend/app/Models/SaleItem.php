<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sale_id',
        'product_id',
        'entered_unit',
        'entered_qty',
        'base_qty',
        'weight_kg',
        'unit_price',
        'line_discount_type',
        'line_discount_value',
        'line_total',
        'net_total',
        'livestock_unit_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entered_qty' => 'decimal:3',
            'base_qty' => 'decimal:3',
            'weight_kg' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'line_discount_type' => DiscountType::class,
            'line_discount_value' => 'decimal:2',
            'line_total' => 'decimal:2',
            'net_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<LivestockUnit, $this>
     */
    public function livestockUnit(): BelongsTo
    {
        return $this->belongsTo(LivestockUnit::class);
    }

    /**
     * @return HasMany<SaleItemAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(SaleItemAllocation::class);
    }

    /**
     * @return HasMany<SaleReturnItem, $this>
     */
    public function returnItems(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }
}
