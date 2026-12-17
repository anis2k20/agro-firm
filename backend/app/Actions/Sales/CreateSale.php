<?php

namespace App\Actions\Sales;

use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Enums\SaleStatus;
use App\Enums\StockMode;
use App\Enums\UnitEventType;
use App\Enums\WithdrawalType;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Models\Voucher;
use App\Services\Accounting\CustomerDueService;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\DiscountDistributor;
use App\Services\Accounting\LotService;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\NumberGenerator;
use App\Services\Accounting\ProductUnitConverter;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Accounting\VoucherService;
use App\Support\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * R9–R13/R17: creates a sale in one transaction: FIFO lot consumption, direct
 * unit outflows, discounts, payments, credit limit and withdrawal checks.
 */
final class CreateSale
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly DiscountDistributor $discounts,
        private readonly ProductUnitConverter $converter,
        private readonly LotService $lots,
        private readonly UnitQuantityService $quantities,
        private readonly CustomerDueService $due,
        private readonly CustomerLedgerService $ledger,
        private readonly VoucherService $vouchers,
        private readonly RedeemVoucher $redeemVoucher,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Sale
    {
        return DB::transaction(function () use ($data): Sale {
            $soldOn = (string) $data['sold_on'];
            $customer = $this->lockCustomer($data['customer_id'] ?? null);
            $products = $this->lockProducts($data['items']);
            $vouchers = $this->lockVouchers((array) ($data['payments'] ?? []), $customer, $soldOn);
            $prepared = $this->prepareLines($data['items'], $products);

            $distribution = $this->discounts->distribute(
                array_map(static fn (array $line): array => [
                    'amount' => $line['amount'],
                    'discount_type' => $line['line_discount_type'],
                    'discount_value' => $line['line_discount_value'],
                ], $prepared),
                (string) ($data['discount_type'] ?? 'none'),
                (string) ($data['discount_value'] ?? '0'),
            );

            $selections = [];
            $unitIds = [];

            foreach ($prepared as $index => $line) {
                $slices = $this->selectSlices($line, $index);

                foreach ($slices as $slice) {
                    $unitIds[] = (int) $slice['livestock_unit_id'];
                }

                $selections[$index] = $slices;
            }

            $blocked = $this->withdrawalIssues(
                $prepared,
                $selections,
                array_values(array_unique($unitIds)),
                $soldOn,
            );

            $confirmed = (bool) ($data['confirm_withdrawal'] ?? false);

            if ($blocked !== []) {
                if (! $confirmed) {
                    throw ValidationException::withMessages([
                        'withdrawal' => __('admin.sales.errors.withdrawal_blocked', [
                            'lines' => implode(' ', $blocked),
                        ]),
                    ]);
                }

                if (! auth()->user()?->can('withdrawal.override')) {
                    throw new AuthorizationException(__('admin.sales.errors.withdrawal_permission'));
                }
            }

            [$paidTotal, $dueAmount] = $this->summarizePayments(
                (array) ($data['payments'] ?? []),
                $distribution['total'],
                $customer,
            );

            $sale = Sale::create([
                'invoice_no' => $this->numbers->next('INV', $soldOn),
                'customer_id' => $customer?->getKey(),
                'sold_on' => $soldOn,
                'subtotal' => $distribution['subtotal'],
                'discount_type' => (string) ($data['discount_type'] ?? 'none'),
                'discount_value' => ($data['discount_type'] ?? 'none') === 'none'
                    ? '0.00'
                    : (string) $data['discount_value'],
                'discount_total' => $distribution['discount_total'],
                'total' => $distribution['total'],
                'paid_total' => $paidTotal,
                'due_amount' => $dueAmount,
                'status' => SaleStatus::Completed->value,
                'withdrawal_overridden' => $blocked !== [] && $confirmed,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($prepared as $index => $line) {
                $lineResult = $distribution['lines'][$index];

                /** @var SaleItem $saleItem */
                $saleItem = $sale->items()->create([
                    'product_id' => $line['product']->getKey(),
                    'entered_unit' => $line['entered_unit'],
                    'entered_qty' => $line['entered_qty'],
                    'base_qty' => $line['base_qty'],
                    'weight_kg' => $line['weight_kg'],
                    'unit_price' => $line['unit_price'],
                    'line_discount_type' => $line['line_discount_type'],
                    'line_discount_value' => $line['line_discount_type'] === 'none'
                        ? '0.00'
                        : $line['line_discount_value'],
                    'line_total' => $lineResult['line_total'],
                    'net_total' => $lineResult['net_total'],
                    'livestock_unit_id' => $line['direct_unit_id'],
                ]);

                $this->createAllocations(
                    $saleItem,
                    $selections[$index],
                    $line['base_qty'],
                    $lineResult['net_total'],
                );

                if ($line['direct_unit_id'] !== null) {
                    $this->recordDirectOutflow(
                        (int) $line['direct_unit_id'],
                        $line['base_qty'],
                        $soldOn,
                        $saleItem,
                    );
                }
            }

            if ($customer !== null) {
                $this->ledger->debit(
                    $customer,
                    LedgerEntryType::Sale,
                    $soldOn,
                    (string) $sale->total,
                    $sale,
                    __('admin.sales.ledger_sale_note', ['no' => $sale->invoice_no]),
                );
            }

            foreach ((array) ($data['payments'] ?? []) as $index => $row) {
                $paidOn = (string) ($row['paid_on'] ?? $soldOn);

                if ((string) $row['method'] === PaymentMethod::Voucher->value) {
                    $code = strtoupper(trim((string) ($row['voucher_code'] ?? '')));

                    $payment = $this->redeemVoucher->handle(
                        $vouchers[$code],
                        $sale,
                        $customer,
                        (string) $row['amount'],
                        $paidOn,
                        'payments.'.$index.'.voucher_code',
                    );
                } else {
                    $payment = $sale->payments()->create([
                        'customer_id' => $customer?->getKey(),
                        'type' => 'sale_payment',
                        'method' => $row['method'],
                        'amount' => MoneyMath::money((string) $row['amount']),
                        'paid_on' => $paidOn,
                        'reference' => $row['reference'] ?? null,
                    ]);
                }

                if ($customer !== null) {
                    $this->ledger->credit(
                        $customer,
                        LedgerEntryType::Payment,
                        $paidOn,
                        (string) $payment->amount,
                        $payment,
                        __('admin.sales.ledger_payment_note', ['no' => $sale->invoice_no]),
                    );
                }
            }

            AuditLogger::log(
                'sales.created',
                $sale,
                [],
                $this->auditPayload($sale),
            );

            if ($blocked !== []) {
                AuditLogger::log(
                    'sales.withdrawal_overridden',
                    $sale,
                    [],
                    [
                        'withdrawal_overridden' => true,
                        'blocked_lines' => $blocked,
                    ],
                );
            }

            return $sale->load(['customer', 'items.product', 'items.allocations', 'payments']);
        });
    }

    private function lockCustomer(mixed $customerId): ?Customer
    {
        if ($customerId === null || $customerId === '') {
            return null;
        }

        $customer = Customer::query()
            ->whereKey((int) $customerId)
            ->lockForUpdate()
            ->firstOrFail();

        if (! $customer->is_active) {
            throw ValidationException::withMessages([
                'customer_id' => __('admin.sales.errors.inactive_customer'),
            ]);
        }

        return $customer;
    }

    /**
     * R15: lock every voucher referenced by a voucher payment before any
     * balance is read, validate ownership/status/expiry and return them keyed
     * by code.
     *
     * @param  array<int, array<string, mixed>>  $payments
     * @return array<string, Voucher>
     */
    private function lockVouchers(array $payments, ?Customer $customer, string $soldOn): array
    {
        $rows = [];

        foreach ($payments as $index => $row) {
            if ((string) ($row['method'] ?? '') === PaymentMethod::Voucher->value) {
                $rows[$index] = $row;
            }
        }

        if ($rows === []) {
            return [];
        }

        if (! auth()->user()?->can('vouchers.redeem')) {
            throw new AuthorizationException(__('admin.vouchers.errors.redeem_permission'));
        }

        $codes = [];

        foreach ($rows as $index => $row) {
            $code = strtoupper(trim((string) ($row['voucher_code'] ?? '')));

            if ($code === '') {
                throw ValidationException::withMessages([
                    'payments.'.$index.'.voucher_code' => __('admin.vouchers.errors.code_required'),
                ]);
            }

            $codes[$index] = $code;
        }

        if ($customer === null) {
            $first = array_key_first($codes);

            throw ValidationException::withMessages([
                'payments.'.$first.'.voucher_code' => __('admin.vouchers.errors.requires_customer'),
            ]);
        }

        $unique = array_values(array_unique($codes));
        sort($unique);

        $locked = Voucher::query()
            ->whereIn('code', $unique)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('code');

        $result = [];

        foreach ($rows as $index => $row) {
            $code = $codes[$index];
            $key = 'payments.'.$index.'.voucher_code';

            /** @var Voucher|null $voucher */
            $voucher = $locked->get($code);

            if ($voucher === null) {
                throw ValidationException::withMessages([
                    $key => __('admin.vouchers.errors.not_found'),
                ]);
            }

            if (! $voucher->isActive()) {
                throw ValidationException::withMessages([
                    $key => __('admin.vouchers.errors.not_active'),
                ]);
            }

            if ($voucher->expires_on !== null && $voucher->expires_on->toDateString() < $soldOn) {
                throw ValidationException::withMessages([
                    $key => __('admin.vouchers.errors.expired', [
                        'date' => $voucher->expires_on->format('d/m/Y'),
                    ]),
                ]);
            }

            if ((int) $voucher->customer_id !== (int) $customer->getKey()) {
                throw ValidationException::withMessages([
                    $key => __('admin.vouchers.errors.wrong_customer'),
                ]);
            }

            $amount = MoneyMath::money((string) ($row['amount'] ?? '0'));
            $balance = $this->vouchers->balance($voucher);

            if (bccomp($amount, $balance, MoneyMath::MONEY_SCALE) > 0) {
                throw ValidationException::withMessages([
                    $key => __('admin.vouchers.errors.insufficient_balance', [
                        'available' => $balance,
                        'requested' => $amount,
                    ]),
                ]);
            }

            $result[$code] = $voucher;
        }

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return \Illuminate\Support\Collection<int, Product>
     */
    private function lockProducts(array $rows): \Illuminate\Support\Collection
    {
        $ids = [];

        foreach ($rows as $row) {
            $ids[] = (int) $row['product_id'];
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        $products = Product::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'items' => __('admin.sales.errors.unknown_product'),
            ]);
        }

        return $products;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     * @return list<array<string, mixed>>
     */
    private function prepareLines(array $rows, \Illuminate\Support\Collection $products): array
    {
        $prepared = [];

        foreach ($rows as $index => $row) {
            /** @var Product $product */
            $product = $products->get((int) $row['product_id']);

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.product_id' => __('admin.sales.errors.inactive_product'),
                ]);
            }

            $enteredUnit = (string) $row['entered_unit'];
            $factor = $this->converter->factorFor($product, $enteredUnit, 'items.'.$index.'.entered_unit');
            $enteredQty = (string) $row['entered_qty'];
            $baseQty = MoneyMath::round(
                MoneyMath::mul($enteredQty, $factor, 8),
                MoneyMath::QUANTITY_SCALE,
            );

            if (bccomp($baseQty, '0', MoneyMath::QUANTITY_SCALE) <= 0) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.entered_qty' => __('admin.sales.errors.quantity_required'),
                ]);
            }

            $unitPrice = (string) $row['unit_price'];
            $amount = MoneyMath::money(MoneyMath::mul($baseQty, $unitPrice, 8));
            $direct = $product->stock_mode === StockMode::Direct;

            $prepared[] = [
                'product' => $product,
                'entered_unit' => $enteredUnit,
                'entered_qty' => $enteredQty,
                'base_qty' => $baseQty,
                'unit_price' => $unitPrice,
                'weight_kg' => $row['weight_kg'] ?? null,
                'line_discount_type' => (string) ($row['line_discount_type'] ?? 'none'),
                'line_discount_value' => (string) ($row['line_discount_value'] ?? '0'),
                'amount' => $amount,
                'direct_unit_id' => $direct ? (int) $row['livestock_unit_id'] : null,
            ];
        }

        return $prepared;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<array{lot: \App\Models\ProductLot|null, livestock_unit_id: int, quantity: string}>
     */
    private function selectSlices(array $line, int $index): array
    {
        /** @var Product $product */
        $product = $line['product'];

        if ($line['direct_unit_id'] !== null) {
            $unit = LivestockUnit::query()
                ->whereKey($line['direct_unit_id'])
                ->lockForUpdate()
                ->first();

            if ($unit === null) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.livestock_unit_id' => __('admin.sales.errors.unknown_unit_record'),
                ]);
            }

            $available = $this->quantities->currentQuantity($unit);

            if (bccomp($line['base_qty'], $available, MoneyMath::QUANTITY_SCALE) > 0) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.entered_qty' => __('admin.sales.errors.insufficient_unit_quantity', [
                        'unit' => $unit->code,
                        'available' => $available,
                        'requested' => $line['base_qty'],
                    ]),
                ]);
            }

            return [[
                'lot' => null,
                'livestock_unit_id' => (int) $unit->getKey(),
                'quantity' => $line['base_qty'],
            ]];
        }

        $slices = $this->lots->takeFifo(
            $product,
            $line['base_qty'],
            'items.'.$index.'.entered_qty',
        );

        return array_map(static fn (array $slice): array => [
            'lot' => $slice['lot'],
            'livestock_unit_id' => (int) $slice['lot']->livestock_unit_id,
            'quantity' => $slice['quantity'],
        ], $slices);
    }

    /**
     * R17: a unit may not sell milk/egg/meat while a treatment withdrawal is
     * still active (withdrawal_until >= sold_on) unless explicitly confirmed.
     *
     * @param  list<array<string, mixed>>  $prepared
     * @param  array<int, list<array{lot: \App\Models\ProductLot|null, livestock_unit_id: int, quantity: string}>>  $selections
     * @param  list<int>  $unitIds
     * @return list<string>
     */
    private function withdrawalIssues(array $prepared, array $selections, array $unitIds, string $soldOn): array
    {
        if ($unitIds === []) {
            return [];
        }

        $applicable = Treatment::query()
            ->whereIn('livestock_unit_id', $unitIds)
            ->whereNull('voided_at')
            ->whereNotNull('withdrawal_until')
            ->where('withdrawal_until', '>=', $soldOn)
            ->get(['livestock_unit_id', 'withdrawal_until', 'withdrawal_applies_to']);

        if ($applicable->isEmpty()) {
            return [];
        }

        $unitCodes = LivestockUnit::query()
            ->whereIn('id', $unitIds)
            ->pluck('code', 'id')
            ->all();

        $issues = [];

        foreach ($prepared as $index => $line) {
            $type = $this->withdrawalType($line['product']);

            if ($type === null) {
                continue;
            }

            $locale = app()->getLocale();
            $productName = $locale === 'bn'
                ? $line['product']->name_bn
                : $line['product']->name_en;

            foreach ($selections[$index] as $slice) {
                foreach ($applicable as $treatment) {
                    if ((int) $treatment->livestock_unit_id !== $slice['livestock_unit_id']) {
                        continue;
                    }

                    $types = (array) ($treatment->withdrawal_applies_to ?? []);

                    if (! in_array($type->value, $types, true)) {
                        continue;
                    }

                    $issues[] = __('admin.sales.errors.withdrawal_line', [
                        'product' => $productName,
                        'unit' => $unitCodes[$slice['livestock_unit_id']] ?? $slice['livestock_unit_id'],
                        'until' => $treatment->withdrawal_until?->format('d/m/Y') ?? '',
                    ]);

                    continue 2;
                }
            }
        }

        return array_values(array_unique($issues));
    }

    private function withdrawalType(Product $product): ?WithdrawalType
    {
        $kind = $product->kind instanceof ProductKind
            ? $product->kind
            : ProductKind::from((string) $product->kind);

        return match ($kind) {
            ProductKind::Egg => WithdrawalType::Egg,
            ProductKind::Milk => WithdrawalType::Milk,
            ProductKind::Bird,
            ProductKind::Duck,
            ProductKind::Fish,
            ProductKind::Goat,
            ProductKind::Cow => WithdrawalType::Meat,
            default => null,
        };
    }

    /**
     * @param  list<array{lot: \App\Models\ProductLot|null, livestock_unit_id: int, quantity: string}>  $slices
     */
    private function createAllocations(
        SaleItem $item,
        array $slices,
        string $baseQty,
        string $netTotal,
    ): void {
        $last = count($slices) - 1;
        $remaining = $netTotal;

        foreach ($slices as $index => $slice) {
            $revenue = $index === $last
                ? $remaining
                : MoneyMath::money(MoneyMath::div(
                    MoneyMath::mul($netTotal, $slice['quantity'], 8),
                    $baseQty,
                    8,
                ));

            $remaining = MoneyMath::sub($remaining, $revenue, MoneyMath::MONEY_SCALE);

            $item->allocations()->create([
                'livestock_unit_id' => $slice['livestock_unit_id'],
                'product_lot_id' => $slice['lot']?->getKey(),
                'quantity' => $slice['quantity'],
                'revenue' => $revenue,
            ]);
        }
    }

    private function recordDirectOutflow(
        int $unitId,
        string $quantity,
        string $soldOn,
        SaleItem $saleItem,
    ): void {
        $unit = LivestockUnit::query()
            ->whereKey($unitId)
            ->lockForUpdate()
            ->firstOrFail();

        $event = UnitEvent::create([
            'livestock_unit_id' => $unit->getKey(),
            'type' => UnitEventType::Sale->value,
            'occurred_on' => $soldOn,
            'quantity' => $quantity,
            'amount' => '0.00',
            'transport_cost' => '0.00',
            'sale_item_id' => $saleItem->getKey(),
            'created_by' => auth()->id(),
        ]);

        AuditLogger::log(
            'unit_events.created',
            $event,
            [],
            $this->auditPayload($event),
        );

        $oldStatus = $unit->status->value;
        $newStatus = $this->quantities->syncStatus($unit);

        if ($oldStatus !== $newStatus->value) {
            AuditLogger::log(
                'livestock_units.status_changed',
                $unit,
                ['status' => $oldStatus],
                ['status' => $newStatus->value],
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $payments
     * @return array{0: string, 1: string} paid total and due amount
     */
    private function summarizePayments(array $payments, string $total, ?Customer $customer): array
    {
        $paid = '0.00';

        foreach ($payments as $index => $row) {
            $amount = MoneyMath::money((string) $row['amount']);

            if (bccomp($amount, '0', MoneyMath::MONEY_SCALE) <= 0) {
                throw ValidationException::withMessages([
                    'payments.'.$index.'.amount' => __('admin.sales.errors.payment_amount_required'),
                ]);
            }

            $paid = MoneyMath::add($paid, $amount, MoneyMath::MONEY_SCALE);
        }

        if (bccomp($paid, $total, MoneyMath::MONEY_SCALE) > 0) {
            throw ValidationException::withMessages([
                'payments' => __('admin.sales.errors.paid_above_total', ['total' => $total]),
            ]);
        }

        $due = MoneyMath::sub($total, $paid, MoneyMath::MONEY_SCALE);

        if ($customer === null && bccomp($due, '0', MoneyMath::MONEY_SCALE) !== 0) {
            throw ValidationException::withMessages([
                'payments' => __('admin.sales.errors.walk_in_requires_full_payment', ['total' => $total]),
            ]);
        }

        if ($customer !== null && bccomp($due, '0', MoneyMath::MONEY_SCALE) > 0) {
            $currentDue = $this->due->currentDue($customer);
            $dueAfter = MoneyMath::add($currentDue, $due, MoneyMath::MONEY_SCALE);
            $limit = (string) $customer->credit_limit;

            if (bccomp($dueAfter, $limit, MoneyMath::MONEY_SCALE) > 0) {
                throw ValidationException::withMessages([
                    'payments' => __('admin.sales.errors.credit_limit_exceeded', [
                        'due' => $dueAfter,
                        'limit' => $limit,
                    ]),
                ]);
            }
        }

        return [$paid, $due];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
