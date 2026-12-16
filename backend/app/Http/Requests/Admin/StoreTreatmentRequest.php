<?php

namespace App\Http\Requests\Admin;

use App\Enums\TreatmentKind;
use App\Enums\WithdrawalType;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTreatmentRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('treatments.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('quantity')) {
            $this->merge([
                'quantity' => $this->normalizeDecimal($this->input('quantity'), MoneyMath::QUANTITY_SCALE),
            ]);
        }

        $appliesTo = $this->input('withdrawal_applies_to');
        if (is_array($appliesTo)) {
            $appliesTo = array_values(array_filter(
                $appliesTo,
                static fn ($value): bool => is_scalar($value) && trim((string) $value) !== '',
            ));
            $this->merge(['withdrawal_applies_to' => $appliesTo]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'livestock_unit_id' => ['required', 'integer', 'exists:livestock_units,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'kind' => ['required', Rule::enum(TreatmentKind::class)],
            'given_on' => ['required', 'date', 'before_or_equal:today'],
            'dose_text' => ['required', 'string', 'min:1', 'max:100'],
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'withdrawal_until' => ['nullable', 'date', 'after_or_equal:given_on'],
            'withdrawal_applies_to' => ['nullable', 'array', 'max:3'],
            'withdrawal_applies_to.*' => ['required', Rule::enum(WithdrawalType::class), 'distinct'],
            'next_due_on' => ['nullable', 'date', 'after_or_equal:given_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $hasUntil = $this->filled('withdrawal_until');
            $hasAppliesTo = is_array($this->input('withdrawal_applies_to'))
                && $this->input('withdrawal_applies_to') !== [];

            if ($hasUntil && ! $hasAppliesTo) {
                $validator->errors()->add(
                    'withdrawal_applies_to',
                    __('admin.treatments.errors.withdrawal_scope_required'),
                );
            }

            if (! $hasUntil && $hasAppliesTo) {
                $validator->errors()->add(
                    'withdrawal_until',
                    __('admin.treatments.errors.withdrawal_until_required'),
                );
            }
        });
    }
}
