<?php

namespace App\Http\Requests\Admin;

use App\Enums\BaseUnit;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ParsesUnitOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    use NormalizesDecimals, ParsesUnitOptions;

    public function authorize(): bool
    {
        return $this->user()?->can('products.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = ['unit_options' => $this->parseUnitOptions($this->input('unit_options'))];

        if ($this->filled('default_price')) {
            $data['default_price'] = $this->normalizeDecimal($this->input('default_price'), 2);
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_bn' => ['required', 'string', 'min:1', 'max:100'],
            'name_en' => ['required', 'string', 'min:1', 'max:100'],
            'kind' => ['required', Rule::enum(ProductKind::class)],
            'stock_mode' => ['required', Rule::enum(StockMode::class)],
            'base_unit' => ['required', Rule::enum(BaseUnit::class)],
            'unit_options' => ['nullable', 'array', 'max:10'],
            'unit_options.*.unit' => ['required', 'string', 'max:20', 'distinct'],
            'unit_options.*.factor' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'default_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'regex:/^\d{1,10}(\.\d{1,2})?$/',
            ],
            'portal_visibility' => ['required', Rule::enum(PortalVisibility::class)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
