<?php

namespace App\Http\Requests\Admin;

use App\Enums\RefundMethod;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleReturnRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('returns.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (is_array($items)) {
            $normalized = [];

            foreach ($items as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                if (! isset($row['base_qty']) || trim((string) $row['base_qty']) === '') {
                    continue;
                }

                $row['base_qty'] = $this->normalizeDecimal(
                    $row['base_qty'],
                    MoneyMath::QUANTITY_SCALE,
                );

                $row['restock'] = filter_var($row['restock'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $normalized[$index] = $row;
            }

            $this->merge(['items' => $normalized]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'returned_on' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'refund_method' => ['required', Rule::enum(RefundMethod::class)],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.sale_item_id' => ['required', 'integer', 'distinct'],
            'items.*.base_qty' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'items.*.restock' => ['sometimes', 'boolean'],
        ];
    }
}
