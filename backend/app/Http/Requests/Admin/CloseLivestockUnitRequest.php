<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CloseLivestockUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('livestock_units.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm' => ['nullable', 'boolean'],
        ];
    }
}
