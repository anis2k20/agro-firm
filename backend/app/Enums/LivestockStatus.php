<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum LivestockStatus: string
{
    use ProvidesOptions;

    case Running = 'running';
    case PartiallySold = 'partially_sold';
    case SoldOut = 'sold_out';
    case Closed = 'closed';
}
