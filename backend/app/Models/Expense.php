<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Services\Accounting\MoneyMath;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'expense_date',
        'amount',
        'description',
        'livestock_unit_id',
        'is_shared',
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
            'category' => ExpenseCategory::class,
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'is_shared' => 'boolean',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Expense>  $query
     * @return Builder<Expense>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function allocatedTotal(): string
    {
        $total = '0.00';

        foreach ($this->allocations as $allocation) {
            $total = MoneyMath::add($total, (string) $allocation->amount, MoneyMath::MONEY_SCALE);
        }

        return $total;
    }

    public function unallocatedAmount(): string
    {
        return MoneyMath::sub((string) $this->amount, $this->allocatedTotal(), MoneyMath::MONEY_SCALE);
    }

    /**
     * @return BelongsTo<LivestockUnit, $this>
     */
    public function livestockUnit(): BelongsTo
    {
        return $this->belongsTo(LivestockUnit::class);
    }

    /**
     * @return HasMany<ExpenseAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(ExpenseAllocation::class);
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
