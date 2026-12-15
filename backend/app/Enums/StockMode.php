<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum StockMode: string
{
    use ProvidesOptions;

    case Lot = 'lot';
    case Direct = 'direct';
}
