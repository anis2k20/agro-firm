<?php

namespace App\Models;

use App\Enums\UnitEventType;
use Database\Factories\UnitEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitEvent extends Model
{
    /** @use HasFactory<UnitEventFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'livestock_unit_id',
        'type',
        'occurred_on',
        'quantity',
        'amount',
        'transport_cost',
        'supplier_id',
        'weight_kg',
        'from_shed_id',
        'to_shed_id',
        'from_pond_id',
        'to_pond_id',
        'cause',
        'sale_item_id',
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
            'type' => UnitEventType::class,
            'occurred_on' => 'date',
            'quantity' => 'decimal:3',
            'amount' => 'decimal:2',
            'transport_cost' => 'decimal:2',
            'weight_kg' => 'decimal:3',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<UnitEvent>  $query
     * @return Builder<UnitEvent>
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
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Shed, $this>
     */
    public function fromShed(): BelongsTo
    {
        return $this->belongsTo(Shed::class, 'from_shed_id');
    }

    /**
     * @return BelongsTo<Shed, $this>
     */
    public function toShed(): BelongsTo
    {
        return $this->belongsTo(Shed::class, 'to_shed_id');
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function fromPond(): BelongsTo
    {
        return $this->belongsTo(Pond::class, 'from_pond_id');
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function toPond(): BelongsTo
    {
        return $this->belongsTo(Pond::class, 'to_pond_id');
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
