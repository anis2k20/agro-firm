<?php

namespace App\Services\Accounting;

use App\Models\NumberSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * R12: numbers come from number_sequences, locked while incrementing.
 */
final class NumberGenerator
{
    public function next(string $prefix, CarbonInterface|string $date): string
    {
        $moment = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $period = $moment->format('Ym');
        $key = $prefix.':'.$period;

        DB::table('number_sequences')->insertOrIgnore([
            'key' => $key,
            'last_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = NumberSequence::query()
            ->where('key', $key)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->last_value = $sequence->last_value + 1;
        $sequence->save();

        return $prefix.'-'.$period.'-'.str_pad((string) $sequence->last_value, 4, '0', STR_PAD_LEFT);
    }
}
