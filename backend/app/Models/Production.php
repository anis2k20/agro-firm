<?php

namespace App\Models;

use Database\Factories\ProductionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Production extends Model
{
    /** @use HasFactory<ProductionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'livestock_unit_id',
        'product_id',
        'produced_on',
        'quantity',
        'notes',
        'voided_at',
        'void_reason',
        'voided_by',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'produced_on' => 'date',
            'quantity' => 'decimal:3',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Production>  $query
     * @return Builder<Production>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * @return BelongsTo<LivestockUnit, $this>
     */
    public function livestockUnit(): BelongsTo
    {
        return $this->belongsTo(LivestockUnit::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasOne<ProductLot, $this>
     */
    public function lot(): HasOne
    {
        return $this->hasOne(ProductLot::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
