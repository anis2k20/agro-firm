<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum ItemUnit: string
{
    use ProvidesOptions;

    case Kg = 'kg';
    case Bag = 'bag';
    case Ml = 'ml';
    case Dose = 'dose';
    case Piece = 'piece';
}
