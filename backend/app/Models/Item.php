<?php

namespace App\Models;

use App\Enums\ItemType;
use App\Enums\ItemUnit;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'name_bn',
        'name_en',
        'unit',
        'reorder_level',
        'default_withdrawal_days',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'unit' => ItemUnit::class,
            'reorder_level' => 'decimal:3',
            'default_withdrawal_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
