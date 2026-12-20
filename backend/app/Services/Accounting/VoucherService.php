<?php

namespace App\Services\Accounting;

use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\Customer;
use App\Models\SaleReturn;
use App\Models\Setting;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Support\Carbon;

/**
 * R12/R15: voucher codes are 8 chars from A-Z/2-9 without O/0/I/1 and unique.
 * Balance = amount - SUM(non-reversed redemptions). Issuing a voucher is a
 * liability: no income/expense and no customer ledger entry.
 */
final class VoucherService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function balance(Voucher $voucher): string
    {
        return $this->balances([$voucher])[(int) $voucher->getKey()];
    }

    /**
     * @param  iterable<Voucher>  $vouchers
     * @return array<int, string>
     */
    public function balances(iterable $vouchers): array
    {
        $balances = [];

        foreach ($vouchers as $voucher) {
            $balances[(int) $voucher->getKey()] = MoneyMath::money((string) $voucher->amount);
        }

        if ($balances === []) {
            return [];
        }

        $redemptions = VoucherRedemption::query()
            ->whereIn('voucher_id', array_keys($balances))
            ->whereNull('reversed_at')
            ->get(['voucher_id', 'amount']);

        foreach ($redemptions as $redemption) {
            $voucherId = (int) $redemption->voucher_id;
            $balances[$voucherId] = MoneyMath::sub(
                $balances[$voucherId],
                (string) $redemption->amount,
                MoneyMath::MONEY_SCALE,
            );
        }

        foreach ($balances as $voucherId => $balance) {
            if (bccomp($balance, '0', MoneyMath::MONEY_SCALE) < 0) {
                $balances[$voucherId] = '0.00';
            }
        }

        return $balances;
    }

    public function customerBalance(Customer $customer): string
    {
        $total = '0.00';

        $vouchers = Voucher::query()
            ->where('customer_id', $customer->getKey())
            ->where('status', VoucherStatus::Active->value)
            ->get();

        foreach ($this->balances($vouchers) as $balance) {
            $total = MoneyMath::add($total, $balance, MoneyMath::MONEY_SCALE);
        }

        return $total;
    }

    public function defaultExpiry(string $issuedOn): string
    {
        $days = (int) (Setting::value('voucher_default_days', '90') ?? 90);

        if ($days < 1) {
            $days = 90;
        }

        return Carbon::parse($issuedOn)->addDays($days)->toDateString();
    }

    public function issue(
        Customer $customer,
        string $amount,
        string $issuedOn,
        VoucherSource $source = VoucherSource::Manual,
        ?SaleReturn $saleReturn = null,
        ?string $notes = null,
        ?string $expiresOn = null,
    ): Voucher {
        return Voucher::create([
            'code' => $this->generateCode(),
            'customer_id' => $customer->getKey(),
            'amount' => MoneyMath::money($amount),
            'issued_on' => $issuedOn,
            'expires_on' => $expiresOn ?? $this->defaultExpiry($issuedOn),
            'source' => $source->value,
            'sale_return_id' => $saleReturn?->getKey(),
            'status' => VoucherStatus::Active->value,
            'notes' => $notes,
            'created_by' => auth()->id(),
        ]);
    }

    public function generateCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 8; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Voucher::query()->where('code', $code)->exists());

        return $code;
    }
}
