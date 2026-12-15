<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum PortalVisibility: string
{
    use ProvidesOptions;

    case Quantity = 'quantity';
    case Availability = 'availability';
    case Hidden = 'hidden';
}
