<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesDecimals;
use Illuminate\Foundation\Http\FormRequest;

class StoreWaterLogRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('water_logs.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->filled('ph')) {
            $data['ph'] = $this->normalizeDecimal($this->input('ph'), 2);
        }

        if ($this->filled('temperature_c')) {
            $data['temperature_c'] = $this->normalizeDecimal($this->input('temperature_c'), 1);
        }

        if ($this->filled('dissolved_oxygen')) {
            $data['dissolved_oxygen'] = $this->normalizeDecimal($this->input('dissolved_oxygen'), 2);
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
            'pond_id' => ['required', 'integer', 'exists:ponds,id'],
            'livestock_unit_id' => ['nullable', 'integer', 'exists:livestock_units,id'],
            'logged_on' => ['required', 'date', 'before_or_equal:today'],
            'ph' => [
                'nullable',
                'numeric',
                'between:0,14',
                'regex:/^\d{1,2}(\.\d{1,2})?$/',
            ],
            'temperature_c' => [
                'nullable',
                'numeric',
                'between:-50,100',
                'regex:/^-?\d{1,2}(\.\d)?$/',
            ],
            'dissolved_oxygen' => [
                'nullable',
                'numeric',
                'between:0,99.99',
                'regex:/^\d{1,2}(\.\d{1,2})?$/',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
