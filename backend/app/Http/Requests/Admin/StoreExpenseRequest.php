<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExpenseCategory;
use App\Enums\SpeciesCategory;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExpenseRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('expenses.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->filled('amount')) {
            $data['amount'] = $this->normalizeDecimal($this->input('amount'), MoneyMath::MONEY_SCALE);
        }

        $allocations = $this->input('allocations');
        if (is_array($allocations)) {
            $normalized = [];

            foreach ($allocations as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $percent = $row['percent'] ?? '';
                if (! is_scalar($percent) || trim((string) $percent) === '') {
                    continue;
                }

                $row['percent'] = $this->normalizeDecimal($percent, MoneyMath::MONEY_SCALE);
                $normalized[] = $row;
            }

            $data['allocations'] = $normalized;
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'description' => ['required', 'string', 'min:1', 'max:2000'],
            'livestock_unit_id' => ['nullable', 'integer', 'exists:livestock_units,id'],
            'is_shared' => ['required', 'boolean'],
            'allocations' => ['nullable', 'array', 'max:5'],
            'allocations.*.sector' => ['required', Rule::enum(SpeciesCategory::class), 'distinct'],
            'allocations.*.percent' => [
                'required',
                'numeric',
                'gt:0',
                'max:100',
                'regex:/^\d{1,3}(\.\d{1,2})?$/',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $isShared = $this->boolean('is_shared');
            $allocations = (array) $this->input('allocations', []);
            $hasUnit = $this->filled('livestock_unit_id');

            if ($isShared) {
                if ($hasUnit) {
                    $validator->errors()->add(
                        'livestock_unit_id',
                        __('admin.expenses.errors.shared_no_unit'),
                    );
                }

                $total = '0.00';
                foreach ($allocations as $row) {
                    $total = MoneyMath::add($total, (string) $row['percent'], MoneyMath::MONEY_SCALE);
                }

                if (bccomp($total, '100', MoneyMath::MONEY_SCALE) > 0) {
                    $validator->errors()->add(
                        'allocations',
                        __('admin.expenses.errors.percent_sum'),
                    );
                }
            } else {
                if (! $hasUnit) {
                    $validator->errors()->add(
                        'livestock_unit_id',
                        __('admin.expenses.errors.direct_unit_required'),
                    );
                }

                if ($allocations !== []) {
                    $validator->errors()->add(
                        'allocations',
                        __('admin.expenses.errors.allocations_only_shared'),
                    );
                }
            }
        });
    }
}
