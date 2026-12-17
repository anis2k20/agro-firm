<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum VoucherSource: string
{
    use ProvidesOptions;

    case Manual = 'manual';
    case Return = 'return';
}
