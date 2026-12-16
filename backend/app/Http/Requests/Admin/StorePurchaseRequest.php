<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('purchases.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'paid_amount' => $this->filled('paid_amount')
                ? $this->normalizeDecimal($this->input('paid_amount'), MoneyMath::MONEY_SCALE)
                : '0.00',
        ];

        $items = $this->input('items');

        if (is_array($items)) {
            $normalized = [];

            foreach ($items as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                if (isset($row['quantity']) && $row['quantity'] !== '') {
                    $row['quantity'] = $this->normalizeDecimal($row['quantity'], MoneyMath::QUANTITY_SCALE);
                }

                if (isset($row['unit_price']) && $row['unit_price'] !== '') {
                    $row['unit_price'] = $this->normalizeDecimal($row['unit_price'], MoneyMath::UNIT_COST_SCALE);
                }

                $normalized[$index] = $row;
            }

            $data['items'] = $normalized;
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchased_on' => ['required', 'date', 'before_or_equal:today'],
            'paid_amount' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id', 'distinct'],
            'items.*.quantity' => [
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
                'max:99999999.9999',
                'regex:/^\d{1,8}(\.\d{1,4})?$/',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $total = '0.00';

            foreach ((array) $this->input('items', []) as $row) {
                $lineTotal = MoneyMath::money(MoneyMath::mul(
                    (string) $row['quantity'],
                    (string) $row['unit_price'],
                    8,
                ));

                $total = MoneyMath::add($total, $lineTotal, MoneyMath::MONEY_SCALE);
            }

            $paid = (string) $this->input('paid_amount', '0.00');

            if (bccomp($paid, $total, MoneyMath::MONEY_SCALE) > 0) {
                $validator->errors()->add(
                    'paid_amount',
                    __('admin.purchases.errors.paid_above_total', ['total' => $total]),
                );
            }
        });
    }
}
