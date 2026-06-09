<?php

namespace App\Http\Requests\Operations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreShiftProductionRequest extends FormRequest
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
            'metric_type' => [
                'required',
                'string',
                Rule::in(['volume', 'advance', 'equipment_hours']),
            ],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit' => [
                'required',
                'string',
                Rule::in(['m3', 'meters', 'hours']),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'client_revision' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'metric_type' => __('validation.attributes.metric_type'),
            'quantity' => __('validation.attributes.quantity'),
            'unit' => __('validation.attributes.unit'),
            'notes' => __('validation.attributes.notes'),
            'client_revision' => __('validation.attributes.client_revision'),
        ];
    }
}
