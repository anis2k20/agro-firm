<?php

namespace App\Models;

use Database\Factories\ProductLotFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductLot extends Model
{
    /** @use HasFactory<ProductLotFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'livestock_unit_id',
        'production_id',
        'produced_on',
        'quantity_in',
        'quantity_remaining',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'produced_on' => 'date',
            'quantity_in' => 'decimal:3',
            'quantity_remaining' => 'decimal:3',
        ];
    }

    /**
     * Lots that still hold sellable stock (FIFO picks these, R9).
     *
     * @param  Builder<ProductLot>  $query
     * @return Builder<ProductLot>
     */
    public function scopeRemaining(Builder $query): Builder
    {
        return $query->where('quantity_remaining', '>', 0);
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
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }
}
