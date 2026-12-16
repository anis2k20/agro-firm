<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductionRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('productions.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('quantity')) {
            $this->merge([
                'quantity' => $this->normalizeDecimal($this->input('quantity'), MoneyMath::QUANTITY_SCALE),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'livestock_unit_id' => ['required', 'integer', 'exists:livestock_units,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'produced_on' => ['required', 'date', 'before_or_equal:today'],
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
