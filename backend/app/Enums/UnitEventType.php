<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum UnitEventType: string
{
    use ProvidesOptions;

    case Purchase = 'purchase';
    case Birth = 'birth';
    case Death = 'death';
    case Sale = 'sale';
    case Cull = 'cull';
    case Weight = 'weight';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';

    public function isInflow(): bool
    {
        return in_array($this, [self::Purchase, self::Birth], true);
    }

    public function isOutflow(): bool
    {
        return in_array($this, [self::Death, self::Sale, self::Cull], true);
    }

    /**
     * @return list<string>
     */
    public static function manuallyRecordableValues(): array
    {
        return [
            self::Purchase->value,
            self::Birth->value,
            self::Death->value,
            self::Weight->value,
            self::Transfer->value,
            self::Cull->value,
        ];
    }
}
