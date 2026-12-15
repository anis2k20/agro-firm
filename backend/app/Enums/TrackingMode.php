<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum TrackingMode: string
{
    use ProvidesOptions;

    case Batch = 'batch';
    case Individual = 'individual';
    case PondCycle = 'pond_cycle';
}
