<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum SpeciesCategory: string
{
    use ProvidesOptions;

    case Fish = 'fish';
    case Cattle = 'cattle';
    case Goat = 'goat';
    case Poultry = 'poultry';
    case Waterfowl = 'waterfowl';
}
