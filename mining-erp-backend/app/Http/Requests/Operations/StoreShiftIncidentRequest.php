<?php

namespace App\Http\Requests\Operations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreShiftIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60', Rule::exists('shift_incident_categories', 'code')],
            'description' => ['required', 'string', 'max:2000'],
            'is_sensitive' => ['sometimes', 'boolean'],
            'client_revision' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => __('validation.attributes.category'),
            'description' => __('validation.attributes.description'),
            'is_sensitive' => __('validation.attributes.is_sensitive'),
            'client_revision' => __('validation.attributes.client_revision'),
        ];
    }
}
