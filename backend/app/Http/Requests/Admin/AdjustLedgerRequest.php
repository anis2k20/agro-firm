<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustLedgerRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('ledger.adjust') ?? false;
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['debit', 'credit'])],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }
}
