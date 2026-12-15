<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBreedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('breeds.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'species_id' => ['required', 'integer', Rule::exists('species', 'id')],
            'name_bn' => ['required', 'string', 'min:1', 'max:100'],
            'name_en' => ['required', 'string', 'min:1', 'max:100'],
        ];
    }
}
