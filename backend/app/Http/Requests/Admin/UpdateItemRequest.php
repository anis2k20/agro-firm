<?php

namespace App\Http\Requests\Admin;

use App\Enums\ItemType;
use App\Enums\ItemUnit;
use App\Http\Requests\Concerns\NormalizesDecimals;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('items.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reorder_level' => $this->filled('reorder_level')
                ? $this->normalizeDecimal($this->input('reorder_level'), 3)
                : '0.000',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ItemType::class)],
            'name_bn' => ['required', 'string', 'min:1', 'max:100'],
            'name_en' => ['required', 'string', 'min:1', 'max:100'],
            'unit' => ['required', Rule::enum(ItemUnit::class)],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'default_withdrawal_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
