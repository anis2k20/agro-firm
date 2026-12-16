<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreVaccineScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('treatments.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'livestock_unit_id' => ['required', 'integer', 'exists:livestock_units,id'],
            'item_id' => ['nullable', 'integer', 'exists:items,id'],
            'title' => ['required', 'string', 'min:1', 'max:150'],
            'due_on' => ['required', 'date'],
        ];
    }
}
