<?php

namespace App\Models;

use Database\Factories\PondFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pond extends Model
{
    /** @use HasFactory<PondFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'area_decimal',
        'depth_ft',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area_decimal' => 'decimal:2',
            'depth_ft' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
