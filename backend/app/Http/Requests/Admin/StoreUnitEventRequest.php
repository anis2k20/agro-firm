<?php

namespace App\Http\Requests\Admin;

use App\Enums\Sex;
use App\Enums\UnitEventType;
use App\Http\Requests\Concerns\NormalizesDecimals;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUnitEventRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return match ($this->input('type')) {
            UnitEventType::Death->value => $user->can('livestock_events.death'),
            UnitEventType::Weight->value => $user->can('livestock_events.weight'),
            default => $user->can('livestock_units.manage'),
        };
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['quantity', 'weight_kg', 'child_weight_kg'] as $field) {
            if ($this->filled($field)) {
                $data[$field] = $this->normalizeDecimal($this->input($field), 3);
            }
        }

        foreach (['amount', 'transport_cost'] as $field) {
            if ($this->filled($field)) {
                $data[$field] = $this->normalizeDecimal($this->input($field), 2);
            }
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
        $type = (string) $this->input('type');

        return [
            'type' => ['required', Rule::in(UnitEventType::manuallyRecordableValues())],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'quantity' => [
                Rule::requiredIf(in_array($type, ['purchase', 'birth', 'death', 'cull'], true)),
                'nullable',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'weight_kg' => [
                Rule::requiredIf($type === UnitEventType::Weight->value),
                'nullable',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
            'amount' => [
                'exclude_unless:type,purchase',
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'transport_cost' => [
                'exclude_unless:type,purchase',
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'supplier_id' => ['exclude_unless:type,purchase', 'nullable', 'integer', 'exists:suppliers,id'],
            'from_shed_id' => ['exclude_unless:type,transfer', 'nullable', 'integer', 'exists:sheds,id'],
            'to_shed_id' => ['exclude_unless:type,transfer', 'nullable', 'integer', 'exists:sheds,id'],
            'from_pond_id' => ['exclude_unless:type,transfer', 'nullable', 'integer', 'exists:ponds,id'],
            'to_pond_id' => ['exclude_unless:type,transfer', 'nullable', 'integer', 'exists:ponds,id'],
            'cause' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'child_code' => [
                'exclude_unless:type,birth',
                'nullable',
                'string',
                'max:30',
                'unique:livestock_units,code',
            ],
            'child_tag_no' => [
                'exclude_unless:type,birth',
                'nullable',
                'string',
                'max:40',
                'unique:livestock_units,tag_no',
            ],
            'child_sex' => ['exclude_unless:type,birth', 'nullable', Rule::enum(Sex::class)],
            'child_weight_kg' => [
                'exclude_unless:type,birth',
                'nullable',
                'numeric',
                'gt:0',
                'max:999999999.999',
                'regex:/^\d{1,9}(\.\d{1,3})?$/',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('type') !== UnitEventType::Transfer->value) {
                return;
            }

            $hasLocation = $this->filled('from_shed_id')
                || $this->filled('to_shed_id')
                || $this->filled('from_pond_id')
                || $this->filled('to_pond_id');

            if (! $hasLocation) {
                $validator->errors()->add(
                    'transfer_location',
                    __('admin.livestock.errors.transfer_location'),
                );
            }
        });
    }
}
