<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum VaccineScheduleStatus: string
{
    use ProvidesOptions;

    case Pending = 'pending';
    case Done = 'done';
    case Skipped = 'skipped';
}
