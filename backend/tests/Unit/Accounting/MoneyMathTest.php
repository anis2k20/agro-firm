<?php

namespace Tests\Unit\Accounting;

use App\Services\Accounting\MoneyMath;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyMathTest extends TestCase
{
    public function test_rounds_half_up_at_the_requested_scale(): void
    {
        $this->assertSame('1.01', MoneyMath::round('1.005', 2));
        $this->assertSame('1.00', MoneyMath::round('1.004', 2));
        $this->assertSame('2.68', MoneyMath::round('2.675', 2));
        $this->assertSame('0.11', MoneyMath::round('0.105', 2));
        $this->assertSame('55.0000', MoneyMath::round('55', 4));
    }

    public function test_rounds_negative_ties_away_from_zero(): void
    {
        $this->assertSame('-1.01', MoneyMath::round('-1.005', 2));
        $this->assertSame('0.00', MoneyMath::round('-0.001', 2));
    }

    public function test_multiplies_quantities_to_money_without_floats(): void
    {
        $this->assertSame('333.00', MoneyMath::money(MoneyMath::mul('0.333', '1000', 8)));
        $this->assertSame('2750.00', MoneyMath::money(MoneyMath::mul('50.000', '55.0000', 8)));
        $this->assertSame('2.01', MoneyMath::money(MoneyMath::mul('1.000', '2.0050', 8)));
    }

    public function test_division_by_zero_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MoneyMath::div('10', '0', 8);
    }
}
