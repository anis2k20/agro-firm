<?php

namespace Tests\Unit\Accounting;

use App\Services\Accounting\DiscountDistributor;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DiscountDistributorTest extends TestCase
{
    public function test_g5_invoice_discount_is_spread_without_losing_a_paisa(): void
    {
        $result = (new DiscountDistributor)->distribute([
            ['amount' => '333.33', 'discount_type' => 'none', 'discount_value' => '0.00'],
            ['amount' => '666.67', 'discount_type' => 'none', 'discount_value' => '0.00'],
        ], 'percent', '10.00');

        $this->assertSame('1000.00', $result['subtotal']);
        $this->assertSame('100.00', $result['discount_total']);
        $this->assertSame('900.00', $result['total']);
        $this->assertSame('300.00', $result['lines'][0]['net_total']);
        $this->assertSame('600.00', $result['lines'][1]['net_total']);

        $sum = '0.00';
        foreach ($result['lines'] as $line) {
            $sum = bcadd($sum, $line['net_total'], 2);
        }

        $this->assertSame($result['total'], $sum);
    }

    public function test_rounding_remainder_goes_to_the_last_line(): void
    {
        $result = (new DiscountDistributor)->distribute([
            ['amount' => '1.00', 'discount_type' => 'none', 'discount_value' => '0.00'],
            ['amount' => '1.00', 'discount_type' => 'none', 'discount_value' => '0.00'],
            ['amount' => '1.00', 'discount_type' => 'none', 'discount_value' => '0.00'],
        ], 'amount', '0.01');

        $this->assertSame('2.99', $result['total']);
        $this->assertSame('0.00', $result['lines'][0]['invoice_discount']);
        $this->assertSame('0.00', $result['lines'][1]['invoice_discount']);
        $this->assertSame('0.01', $result['lines'][2]['invoice_discount']);
        $this->assertSame('0.99', $result['lines'][2]['net_total']);
    }

    public function test_line_discount_is_applied_before_the_invoice_discount(): void
    {
        $result = (new DiscountDistributor)->distribute([
            ['amount' => '100.00', 'discount_type' => 'amount', 'discount_value' => '10.00'],
            ['amount' => '100.00', 'discount_type' => 'percent', 'discount_value' => '10.00'],
        ], 'percent', '10.00');

        $this->assertSame('200.00', $result['subtotal']);
        $this->assertSame('20.00', $result['lines'][0]['line_discount']);
        $this->assertSame('10.00', $result['lines'][1]['line_discount']);
        $this->assertSame('90.00', $result['lines'][0]['line_total']);
        $this->assertSame('90.00', $result['lines'][1]['line_total']);
        $this->assertSame('18.00', $result['lines'][0]['invoice_discount']);
        $this->assertSame('18.00', $result['lines'][1]['invoice_discount']);
        $this->assertSame('72.00', $result['lines'][0]['net_total']);
        $this->assertSame('72.00', $result['lines'][1]['net_total']);
        $this->assertSame('144.00', $result['total']);
        $this->assertSame('200.00', $result['subtotal']);
        $this->assertSame('56.00', $result['discount_total']);
    }

    public function test_discount_above_the_amount_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new DiscountDistributor)->distribute([
            ['amount' => '100.00', 'discount_type' => 'none', 'discount_value' => '0.00'],
        ], 'amount', '100.01');
    }

    public function test_percent_above_hundred_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        (new DiscountDistributor)->distribute([
            ['amount' => '100.00', 'discount_type' => 'none', 'discount_value' => '0.00'],
        ], 'percent', '100.01');
    }

    public function test_none_discount_ignores_stray_value(): void
    {
        $result = (new DiscountDistributor)->distribute([
            ['amount' => '50.00', 'discount_type' => 'none', 'discount_value' => '25.00'],
        ], 'none', '50.00');

        $this->assertSame('0.00', $result['discount_total']);
        $this->assertSame('50.00', $result['total']);
    }
}
