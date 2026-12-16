<?php

namespace App\Http\Requests\Admin;

use App\Enums\VaccineScheduleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVaccineScheduleStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                VaccineScheduleStatus::Done->value,
                VaccineScheduleStatus::Skipped->value,
            ])],
            'treatment_id' => ['nullable', 'integer', 'exists:treatments,id'],
        ];
    }
}
