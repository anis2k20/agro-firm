<?php

namespace App\Services\Accounting;

use App\Enums\DiscountType;
use Illuminate\Validation\ValidationException;

/**
 * R11: line discounts are applied first, then the invoice discount (amount or
 * percent of the post-line subtotal) is spread over the lines proportionally.
 * Rounding remainder goes to the last line so the line nets sum exactly to the
 * sale total. Everything is bcmath; no float is ever used.
 */
final class DiscountDistributor
{
    /**
     * @param  list<array{amount: string, discount_type: string, discount_value: string}>  $lines
     * @return array{
     *     lines: list<array{line_discount: string, line_total: string, invoice_discount: string, net_total: string}>,
     *     subtotal: string,
     *     discount_total: string,
     *     total: string
     * }
     */
    public function distribute(array $lines, string $invoiceType, string $invoiceValue): array
    {
        $rawSubtotal = '0.00';
        $lineDiscountTotal = '0.00';
        $postLineSubtotal = '0.00';
        $working = [];

        foreach ($lines as $index => $line) {
            $amount = MoneyMath::money((string) $line['amount']);
            $lineDiscount = $this->lineDiscount(
                $amount,
                (string) $line['discount_type'],
                (string) $line['discount_value'],
                'items.'.$index.'.line_discount_value',
            );

            $lineTotal = MoneyMath::sub($amount, $lineDiscount, MoneyMath::MONEY_SCALE);

            $rawSubtotal = MoneyMath::add($rawSubtotal, $amount, MoneyMath::MONEY_SCALE);
            $lineDiscountTotal = MoneyMath::add($lineDiscountTotal, $lineDiscount, MoneyMath::MONEY_SCALE);
            $postLineSubtotal = MoneyMath::add($postLineSubtotal, $lineTotal, MoneyMath::MONEY_SCALE);

            $working[] = [
                'amount' => $amount,
                'line_discount' => $lineDiscount,
                'line_total' => $lineTotal,
            ];
        }

        $invoiceDiscount = $this->invoiceDiscount(
            $postLineSubtotal,
            $invoiceType,
            $invoiceValue,
            'discount_value',
        );

        if (bccomp($invoiceDiscount, $postLineSubtotal, MoneyMath::MONEY_SCALE) > 0) {
            throw ValidationException::withMessages([
                'discount_value' => __('admin.sales.errors.discount_above_subtotal', [
                    'subtotal' => $postLineSubtotal,
                ]),
            ]);
        }

        $lastIndex = count($working) - 1;
        $allocated = '0.00';
        $result = [];

        foreach ($working as $index => $line) {
            if ($index === $lastIndex) {
                $share = MoneyMath::sub($invoiceDiscount, $allocated, MoneyMath::MONEY_SCALE);
            } else {
                $share = bccomp($postLineSubtotal, '0', MoneyMath::MONEY_SCALE) === 0
                    ? '0.00'
                    : MoneyMath::money(MoneyMath::div(
                        MoneyMath::mul($invoiceDiscount, $line['line_total'], 8),
                        $postLineSubtotal,
                        8,
                    ));

                $allocated = MoneyMath::add($allocated, $share, MoneyMath::MONEY_SCALE);
            }

            $result[] = [
                'line_discount' => $line['line_discount'],
                'line_total' => $line['line_total'],
                'invoice_discount' => $share,
                'net_total' => MoneyMath::sub($line['line_total'], $share, MoneyMath::MONEY_SCALE),
            ];
        }

        $discountTotal = MoneyMath::add($lineDiscountTotal, $invoiceDiscount, MoneyMath::MONEY_SCALE);

        return [
            'lines' => $result,
            'subtotal' => $rawSubtotal,
            'discount_total' => $discountTotal,
            'total' => MoneyMath::sub($rawSubtotal, $discountTotal, MoneyMath::MONEY_SCALE),
        ];
    }

    private function lineDiscount(
        string $amount,
        string $type,
        string $value,
        string $errorKey,
    ): string {
        $discountType = DiscountType::tryFrom($type) ?? DiscountType::None;

        if ($discountType === DiscountType::None) {
            return '0.00';
        }

        $discount = $this->value($amount, $discountType, $value, $errorKey);

        if (bccomp($discount, $amount, MoneyMath::MONEY_SCALE) > 0) {
            throw ValidationException::withMessages([
                $errorKey => __('admin.sales.errors.line_discount_above_amount', [
                    'amount' => $amount,
                ]),
            ]);
        }

        return $discount;
    }

    private function invoiceDiscount(
        string $subtotal,
        string $type,
        string $value,
        string $errorKey,
    ): string {
        $discountType = DiscountType::tryFrom($type) ?? DiscountType::None;

        if ($discountType === DiscountType::None) {
            return '0.00';
        }

        return $this->value($subtotal, $discountType, $value, $errorKey);
    }

    private function value(string $base, DiscountType $type, string $value, string $errorKey): string
    {
        $value = MoneyMath::money($value);

        if (bccomp($value, '0', MoneyMath::MONEY_SCALE) < 0) {
            throw ValidationException::withMessages([
                $errorKey => __('admin.sales.errors.discount_negative'),
            ]);
        }

        if ($type === DiscountType::Amount) {
            return $value;
        }

        if (bccomp($value, '100', MoneyMath::MONEY_SCALE) > 0) {
            throw ValidationException::withMessages([
                $errorKey => __('admin.sales.errors.discount_percent_above_hundred'),
            ]);
        }

        $fraction = MoneyMath::div($value, '100', 8);

        return MoneyMath::money(MoneyMath::mul($base, $fraction, 8));
    }
}
