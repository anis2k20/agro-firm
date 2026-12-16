<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum TreatmentKind: string
{
    use ProvidesOptions;

    case Treatment = 'treatment';
    case Vaccination = 'vaccination';
    case Deworming = 'deworming';
}
