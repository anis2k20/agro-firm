<?php

namespace Tests\Unit\Accounting;

use App\Services\Accounting\WeightedAverageCost;
use PHPUnit\Framework\TestCase;

class WeightedAverageCostTest extends TestCase
{
    public function test_g1_first_purchase_sets_the_average_to_the_unit_price(): void
    {
        $average = (new WeightedAverageCost)->newAverageCost('0.000', '0.0000', '100.000', '50.0000');

        $this->assertSame('50.0000', $average);
    }

    public function test_g1_second_purchase_weights_the_average_to_four_decimals(): void
    {
        $average = (new WeightedAverageCost)->newAverageCost('100.000', '50.0000', '100.000', '60.0000');

        $this->assertSame('55.0000', $average);
    }

    public function test_average_is_rounded_half_up_to_four_decimals(): void
    {
        // (100 x 33.3333) + (50 x 66.6667) = 6,666.6650, over 150 units = 44.4444333...
        $average = (new WeightedAverageCost)->newAverageCost('100.000', '33.3333', '50.000', '66.6667');

        $this->assertSame('44.4444', $average);
    }

    public function test_zero_total_quantity_returns_zero_average(): void
    {
        $average = (new WeightedAverageCost)->newAverageCost('0.000', '0.0000', '0.000', '0.0000');

        $this->assertSame('0.0000', $average);
    }
}
