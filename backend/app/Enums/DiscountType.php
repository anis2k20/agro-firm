<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum DiscountType: string
{
    use ProvidesOptions;

    case None = 'none';
    case Amount = 'amount';
    case Percent = 'percent';
}
