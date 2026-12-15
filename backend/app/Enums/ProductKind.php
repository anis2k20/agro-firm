<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum ProductKind: string
{
    use ProvidesOptions;

    case Egg = 'egg';
    case Milk = 'milk';
    case Bird = 'bird';
    case Duck = 'duck';
    case Fish = 'fish';
    case Goat = 'goat';
    case Cow = 'cow';
    case Other = 'other';
}
