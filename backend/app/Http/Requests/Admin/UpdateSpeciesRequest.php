<?php

namespace App\Http\Requests\Admin;

use App\Enums\SpeciesCategory;
use App\Enums\TrackingMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSpeciesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('species.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_bn' => ['required', 'string', 'min:1', 'max:100'],
            'name_en' => ['required', 'string', 'min:1', 'max:100'],
            'category' => ['required', Rule::enum(SpeciesCategory::class)],
            'tracking_mode' => ['required', Rule::enum(TrackingMode::class)],
        ];
    }
}
