<?php

namespace App\Http\Requests\Operations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpsertShiftValidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|\Illuminate\Contracts\Validation\ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                'string',
                Rule::in(['pending', 'approved', 'rework']),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'client_revision' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => __('validation.attributes.decision'),
            'notes' => __('validation.attributes.notes'),
            'client_revision' => __('validation.attributes.client_revision'),
        ];
    }
}
