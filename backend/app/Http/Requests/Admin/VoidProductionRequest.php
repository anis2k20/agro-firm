<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VoidProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rows.void') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }
}
