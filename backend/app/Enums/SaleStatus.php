<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum SaleStatus: string
{
    use ProvidesOptions;

    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
