<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum ItemType: string
{
    use ProvidesOptions;

    case Feed = 'feed';
    case Medicine = 'medicine';
    case Vaccine = 'vaccine';
    case Other = 'other';
}
