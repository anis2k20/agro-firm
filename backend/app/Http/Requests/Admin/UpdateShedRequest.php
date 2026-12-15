<?php

namespace App\Http\Requests\Admin;

use App\Enums\SpeciesCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sheds.update') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('species_category') === '') {
            $this->merge(['species_category' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'species_category' => ['nullable', Rule::enum(SpeciesCategory::class)],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
