<?php

namespace App\Http\Requests\Operations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreShiftHaulageRecordRequest extends FormRequest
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
            'equipment_type' => [
                'required',
                'string',
                Rule::in(['scooptram', 'low_profile']),
            ],
            'operator_name' => ['required', 'string', 'max:255'],
            'front_id' => ['nullable', 'string', 'max:60'],
            'bucket_count' => ['nullable', 'integer', 'min:0'],
            'trip_count' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'client_revision' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.origin_type' => [
                'required',
                'string',
                Rule::in(['front', 'yard', 'truck']),
            ],
            'lines.*.origin_reference' => ['nullable', 'string', 'max:120'],
            'lines.*.destination_type' => [
                'required',
                'string',
                Rule::in(['front', 'yard', 'truck']),
            ],
            'lines.*.destination_reference' => ['nullable', 'string', 'max:120'],
            'lines.*.trip_count' => ['nullable', 'integer', 'min:0'],
            'lines.*.bucket_count' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
