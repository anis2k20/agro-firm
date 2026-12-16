<?php

namespace App\Services\Accounting;

use InvalidArgumentException;

/**
 * R1: money is DECIMAL(12,2), quantity DECIMAL(12,3), unit cost DECIMAL(12,4).
 * Every operation uses bcmath; floats are never used for money or stock.
 */
final class MoneyMath
{
    public const MONEY_SCALE = 2;

    public const QUANTITY_SCALE = 3;

    public const UNIT_COST_SCALE = 4;

    public static function add(string $left, string $right, int $scale): string
    {
        return bcadd($left, $right, $scale);
    }

    public static function sub(string $left, string $right, int $scale): string
    {
        return bcsub($left, $right, $scale);
    }

    public static function mul(string $left, string $right, int $scale): string
    {
        return bcmul($left, $right, $scale);
    }

    public static function div(string $left, string $right, int $scale): string
    {
        if (bccomp($right, '0', $scale) === 0) {
            throw new InvalidArgumentException('Division by zero.');
        }

        return bcdiv($left, $right, $scale);
    }

    /**
     * R1: round half-up (ties away from zero) to the given scale.
     */
    public static function round(string $value, int $scale): string
    {
        $value = trim($value);

        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Value to round must be numeric.');
        }

        $negative = str_starts_with($value, '-');

        if ($negative) {
            $value = substr($value, 1);
        }

        $half = '0.'.str_repeat('0', $scale).'5';
        $rounded = bcadd($value, $half, $scale);

        if ($negative && bccomp($rounded, '0', $scale) !== 0) {
            return '-'.$rounded;
        }

        return $rounded;
    }

    public static function money(string $value): string
    {
        return self::round($value, self::MONEY_SCALE);
    }
}
