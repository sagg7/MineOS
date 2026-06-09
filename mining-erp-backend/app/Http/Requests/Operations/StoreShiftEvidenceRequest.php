<?php

namespace App\Http\Requests\Operations;

use Illuminate\Foundation\Http\FormRequest;

final class StoreShiftEvidenceRequest extends FormRequest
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
            'file' => ['required', 'file', 'max:20480'],
            'shift_incident_id' => ['nullable', 'integer', 'exists:shift_incidents,id'],
            'client_revision' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => __('validation.attributes.file'),
            'shift_incident_id' => __('validation.attributes.shift_incident_id'),
            'client_revision' => __('validation.attributes.client_revision'),
        ];
    }
}
