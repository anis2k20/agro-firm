<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Models\Customer;
use App\Services\Accounting\MoneyMath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('customers.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->filled('phone')) {
            $data['phone'] = trim((string) $this->input('phone'));
        } elseif ($this->has('phone')) {
            $data['phone'] = null;
        }

        if ($this->filled('credit_limit')) {
            $data['credit_limit'] = $this->normalizeDecimal(
                $this->input('credit_limit'),
                MoneyMath::MONEY_SCALE,
            );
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
        /** @var Customer|null $customer */
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'min:1', 'max:150'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s]{5,30}$/',
                Rule::unique('customers', 'phone')->ignore($customer?->getKey()),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
            'credit_limit' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
