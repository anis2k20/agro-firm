<?php

namespace App\Http\Requests\Concerns;

trait NormalizesDecimals
{
    /**
     * Normalize a decimal string to a fixed scale without floating point math.
     */
    protected function normalizeDecimal(mixed $value, int $scale): mixed
    {
        if (! is_string($value) && ! is_int($value)) {
            return $value;
        }

        $value = trim((string) $value);
        $integerDigits = 12 - $scale;
        $pattern = sprintf('/^\d{1,%d}(\.\d{1,%d})?$/', $integerDigits, $scale);

        if (preg_match($pattern, $value) !== 1) {
            return $value;
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return $whole.'.'.str_pad($fraction, $scale, '0');
    }
}
