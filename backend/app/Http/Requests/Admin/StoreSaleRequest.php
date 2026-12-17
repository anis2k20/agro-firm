<?php

namespace App\Http\Requests\Admin;

use App\Enums\DiscountType;
use App\Enums\PaymentMethod;
use App\Enums\StockMode;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Models\Product;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaleRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('sales.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'confirm_withdrawal' => $this->boolean('confirm_withdrawal'),
            'discount_type' => $this->filled('discount_type')
                ? (string) $this->input('discount_type')
                : DiscountType::None->value,
        ];

        if ($this->filled('discount_value')) {
            $data['discount_value'] = $this->normalizeDecimal(
                $this->input('discount_value'),
                MoneyMath::MONEY_SCALE,
            );
        }

        $items = $this->input('items');

        if (is_array($items)) {
            $normalized = [];

            foreach ($items as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach (['entered_qty' => MoneyMath::QUANTITY_SCALE, 'weight_kg' => MoneyMath::QUANTITY_SCALE] as $field => $scale) {
                    if (isset($row[$field]) && $row[$field] !== '') {
                        $row[$field] = $this->normalizeDecimal($row[$field], $scale);
                    }
                }

                foreach (['unit_price' => MoneyMath::MONEY_SCALE, 'line_discount_value' => MoneyMath::MONEY_SCALE] as $field => $scale) {
                    if (isset($row[$field]) && $row[$field] !== '') {
                        $row[$field] = $this->normalizeDecimal($row[$field], $scale);
                    }
                }

                $row['line_discount_type'] = isset($row['line_discount_type']) && $row['line_discount_type'] !== ''
                    ? (string) $row['line_discount_type']
                    : DiscountType::None->value;

                $row['line_discount_value'] = $row['line_discount_value'] ?? '0.00';

                $normalized[$index] = $row;
            }

            $data['items'] = $normalized;
        }

        $payments = $this->input('payments');

        if (is_array($payments)) {
            $normalizedPayments = [];

            foreach ($payments as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                if (isset($row['amount']) && $row['amount'] !== '') {
                    $row['amount'] = $this->normalizeDecimal($row['amount'], MoneyMath::MONEY_SCALE);
                }

                if (isset($row['voucher_code']) && is_string($row['voucher_code'])) {
                    $row['voucher_code'] = strtoupper(trim($row['voucher_code']));
                }

                $normalizedPayments[$index] = $row;
            }

            $data['payments'] = $normalizedPayments;
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'sold_on' => ['required', 'date', 'before_or_equal:today'],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'confirm_withdrawal' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id', 'distinct'],
            'items.*.entered_unit' => ['required', 'string', 'max:20'],
            'items.*.entered_qty' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'items.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'items.*.weight_kg' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'items.*.line_discount_type' => ['required', Rule::enum(DiscountType::class)],
            'items.*.line_discount_value' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'items.*.livestock_unit_id' => ['nullable', 'integer', 'exists:livestock_units,id'],
            'payments' => ['nullable', 'array', 'max:10'],
            'payments.*.method' => ['required', Rule::in(PaymentMethod::collectedValues())],
            'payments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'payments.*.paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'payments.*.reference' => ['nullable', 'string', 'max:60'],
            'payments.*.voucher_code' => [
                'nullable',
                'string',
                'max:12',
                'regex:/^[A-Z2-9]{8}$/',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $rows = (array) $this->input('items', []);
            $ids = [];

            foreach ($rows as $row) {
                $ids[] = (int) $row['product_id'];
            }

            $products = Product::query()
                ->whereIn('id', array_values(array_unique($ids)))
                ->get(['id', 'stock_mode'])
                ->keyBy('id');

            foreach ($rows as $index => $row) {
                $product = $products->get((int) $row['product_id']);

                if ($product === null) {
                    continue;
                }

                $isDirect = $product->stock_mode === StockMode::Direct;

                if ($isDirect && ($row['livestock_unit_id'] ?? null) === null) {
                    $validator->errors()->add(
                        'items.'.$index.'.livestock_unit_id',
                        __('admin.sales.errors.direct_unit_required'),
                    );
                }
            }

            $payments = (array) $this->input('payments', []);

            foreach ($payments as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                if (($row['method'] ?? '') === PaymentMethod::Voucher->value
                    && trim((string) ($row['voucher_code'] ?? '')) === '') {
                    $validator->errors()->add(
                        'payments.'.$index.'.voucher_code',
                        __('admin.vouchers.errors.code_required'),
                    );
                }
            }
        });
    }
}
