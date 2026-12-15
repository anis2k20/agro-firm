<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum BaseUnit: string
{
    use ProvidesOptions;

    case Piece = 'piece';
    case Kg = 'kg';
    case Liter = 'liter';
    case Head = 'head';
}
