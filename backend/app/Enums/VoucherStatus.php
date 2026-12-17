<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum VoucherStatus: string
{
    use ProvidesOptions;

    case Active = 'active';
    case Cancelled = 'cancelled';
}
