<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum RefundMethod: string
{
    use ProvidesOptions;

    case Cash = 'cash';
    case AdjustDue = 'adjust_due';
    case Voucher = 'voucher';
}
