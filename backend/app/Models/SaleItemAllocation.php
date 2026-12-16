<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItemAllocation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sale_item_id',
        'livestock_unit_id',
        'product_lot_id',
        'quantity',
        'revenue',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'revenue' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SaleItem, $this>
     */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    /**
     * @return BelongsTo<LivestockUnit, $this>
     */
    public function livestockUnit(): BelongsTo
    {
        return $this->belongsTo(LivestockUnit::class);
    }

    /**
     * @return BelongsTo<ProductLot, $this>
     */
    public function productLot(): BelongsTo
    {
        return $this->belongsTo(ProductLot::class);
    }
}
