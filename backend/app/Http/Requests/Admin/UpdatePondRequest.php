<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesDecimals;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePondRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('ponds.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'area_decimal' => $this->filled('area_decimal')
                ? $this->normalizeDecimal($this->input('area_decimal'), 2)
                : null,
            'depth_ft' => $this->filled('depth_ft')
                ? $this->normalizeDecimal($this->input('depth_ft'), 2)
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'area_decimal' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'depth_ft' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
