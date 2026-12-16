<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum PaymentMethod: string
{
    use ProvidesOptions;

    case Cash = 'cash';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Bank = 'bank';
    case Voucher = 'voucher';

    /**
     * R13 methods a sale may collect in M7. Voucher redemption lands in M8 (R15).
     *
     * @return list<string>
     */
    public static function collectedValues(): array
    {
        return [
            self::Cash->value,
            self::Bkash->value,
            self::Nagad->value,
            self::Bank->value,
        ];
    }
}
