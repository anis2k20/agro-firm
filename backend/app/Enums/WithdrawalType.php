<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum WithdrawalType: string
{
    use ProvidesOptions;

    case Milk = 'milk';
    case Egg = 'egg';
    case Meat = 'meat';
}
