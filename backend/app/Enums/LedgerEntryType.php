<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum LedgerEntryType: string
{
    use ProvidesOptions;

    case Sale = 'sale';
    case Payment = 'payment';
    case ReturnAdjustment = 'return_adjustment';
    case Cancellation = 'cancellation';
    case Adjustment = 'adjustment';
}
