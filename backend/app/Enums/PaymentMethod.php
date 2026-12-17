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
     * R13/R15 methods a sale may collect (voucher redemption is added in M8).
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
            self::Voucher->value,
        ];
    }

    /**
     * Methods accepted when collecting an open due (a voucher is redeemed at
     * sale time, not as a due collection).
     *
     * @return list<string>
     */
    public static function dueCollectionValues(): array
    {
        return [
            self::Cash->value,
            self::Bkash->value,
            self::Nagad->value,
            self::Bank->value,
        ];
    }
}
