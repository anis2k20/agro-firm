<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectDueRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('dues.collect') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('amount')) {
            $this->merge([
                'amount' => $this->normalizeDecimal(
                    $this->input('amount'),
                    MoneyMath::MONEY_SCALE,
                ),
            ]);
        }

        if ($this->filled('reference')) {
            $this->merge(['reference' => trim((string) $this->input('reference'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'method' => ['required', Rule::in(PaymentMethod::dueCollectionValues())],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:60'],
        ];
    }
}
