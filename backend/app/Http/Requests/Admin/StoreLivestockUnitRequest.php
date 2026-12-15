<?php

namespace App\Http\Requests\Admin;

use App\Enums\Sex;
use App\Enums\TrackingMode;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Models\Breed;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLivestockUnitRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()?->can('livestock_units.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $stockings = $this->input('stockings');

        if (is_array($stockings)) {
            foreach ($stockings as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                if (isset($row['avg_weight_g']) && $row['avg_weight_g'] !== '') {
                    $stockings[$index]['avg_weight_g'] = $this->normalizeDecimal($row['avg_weight_g'], 2);
                }
            }

            $this->merge(['stockings' => $stockings]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isPondCycle = $this->input('tracking_mode') === TrackingMode::PondCycle->value;

        return [
            'code' => ['required', 'string', 'min:1', 'max:30', 'unique:livestock_units,code'],
            'tracking_mode' => ['required', Rule::enum(TrackingMode::class)],
            'species_id' => [
                'nullable',
                'required_unless:tracking_mode,pond_cycle',
                'integer',
                'exists:species,id',
            ],
            'breed_id' => ['nullable', 'integer', 'exists:breeds,id'],
            'shed_id' => ['nullable', 'integer', 'exists:sheds,id'],
            'pond_id' => ['nullable', 'integer', 'exists:ponds,id'],
            'tag_no' => ['nullable', 'string', 'max:40', 'unique:livestock_units,tag_no'],
            'sex' => ['nullable', Rule::enum(Sex::class)],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'dam_id' => ['nullable', 'integer', 'exists:livestock_units,id'],
            'started_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'stockings' => [
                Rule::requiredIf($isPondCycle),
                Rule::prohibitedIf(! $isPondCycle),
                'array',
                'min:1',
                'max:20',
            ],
            'stockings.*.species_id' => ['required', 'integer', 'exists:species,id'],
            'stockings.*.quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'stockings.*.avg_weight_g' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999.99',
                'regex:/^\d{1,6}(\.\d{1,2})?$/',
            ],
            'stockings.*.stocked_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $speciesId = $this->input('species_id');
            $breedId = $this->input('breed_id');

            if ($speciesId !== null && $breedId !== null) {
                $breedSpeciesId = Breed::query()->whereKey($breedId)->value('species_id');

                if ((int) $breedSpeciesId !== (int) $speciesId) {
                    $validator->errors()->add('breed_id', __('admin.livestock.errors.breed_species_mismatch'));
                }
            }
        });
    }
}
