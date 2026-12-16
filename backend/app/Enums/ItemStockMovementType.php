<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum ItemStockMovementType: string
{
    use ProvidesOptions;

    case Purchase = 'purchase';
    case Feeding = 'feeding';
    case Treatment = 'treatment';
    case Adjustment = 'adjustment';
    case Wastage = 'wastage';
    case Reversal = 'reversal';

    public function isInflow(): bool
    {
        return $this === self::Purchase || $this === self::Adjustment;
    }

    public function isOutflow(): bool
    {
        return $this === self::Feeding || $this === self::Treatment || $this === self::Wastage;
    }
}
