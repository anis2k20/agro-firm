<?php

namespace App\Models;

use App\Enums\LivestockStatus;
use App\Enums\Sex;
use App\Enums\TrackingMode;
use Database\Factories\LivestockUnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LivestockUnit extends Model
{
    /** @use HasFactory<LivestockUnitFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'tracking_mode',
        'species_id',
        'breed_id',
        'shed_id',
        'pond_id',
        'tag_no',
        'sex',
        'dob',
        'dam_id',
        'started_on',
        'closed_on',
        'status',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tracking_mode' => TrackingMode::class,
            'sex' => Sex::class,
            'status' => LivestockStatus::class,
            'dob' => 'date',
            'started_on' => 'date',
            'closed_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    /**
     * @return BelongsTo<Breed, $this>
     */
    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    /**
     * @return BelongsTo<Shed, $this>
     */
    public function shed(): BelongsTo
    {
        return $this->belongsTo(Shed::class);
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function pond(): BelongsTo
    {
        return $this->belongsTo(Pond::class);
    }

    /**
     * @return BelongsTo<LivestockUnit, $this>
     */
    public function dam(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dam_id');
    }

    /**
     * @return HasMany<LivestockUnit, $this>
     */
    public function offspring(): HasMany
    {
        return $this->hasMany(self::class, 'dam_id');
    }

    /**
     * @return HasMany<UnitStocking, $this>
     */
    public function stockings(): HasMany
    {
        return $this->hasMany(UnitStocking::class);
    }

    /**
     * @return HasMany<UnitEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(UnitEvent::class);
    }

    /**
     * @return HasMany<Feeding, $this>
     */
    public function feedings(): HasMany
    {
        return $this->hasMany(Feeding::class);
    }

    /**
     * @return HasMany<Treatment, $this>
     */
    public function treatments(): HasMany
    {
        return $this->hasMany(Treatment::class);
    }

    /**
     * @return HasMany<VaccineSchedule, $this>
     */
    public function vaccineSchedules(): HasMany
    {
        return $this->hasMany(VaccineSchedule::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<Production, $this>
     */
    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
