<?php

namespace App\Models;

use App\Enums\SpeciesCategory;
use Database\Factories\ShedFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shed extends Model
{
    /** @use HasFactory<ShedFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'species_category',
        'capacity',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'species_category' => SpeciesCategory::class,
            'capacity' => 'integer',
        ];
    }
}
