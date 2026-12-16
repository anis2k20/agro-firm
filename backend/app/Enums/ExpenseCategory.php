<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum ExpenseCategory: string
{
    use ProvidesOptions;

    case Labor = 'labor';
    case Electricity = 'electricity';
    case Water = 'water';
    case Repair = 'repair';
    case PondPrep = 'pond_prep';
    case Transport = 'transport';
    case Other = 'other';
}
