<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum PaymentType: string
{
    use ProvidesOptions;

    case SalePayment = 'sale_payment';
    case DueCollection = 'due_collection';
}
