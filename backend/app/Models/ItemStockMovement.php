<?php

namespace App\Models;

use App\Enums\ItemStockMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ItemStockMovement extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'type',
        'quantity',
        'unit_cost',
        'running_qty',
        'running_avg_cost',
        'moved_on',
        'reference_type',
        'reference_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ItemStockMovementType::class,
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'running_qty' => 'decimal:3',
            'running_avg_cost' => 'decimal:4',
            'moved_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
