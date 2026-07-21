<?php

namespace App\Http\Requests\Operations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreShiftRequest extends FormRequest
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
            'shift_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'front_id' => ['required_without:segments', 'string', 'max:50', Rule::exists('shift_fronts', 'code')],
            'crew_name' => ['required_without:segments', 'string', 'max:120', Rule::exists('shift_crews', 'code')],
            'supervisor_name' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'segments' => ['nullable', 'array', 'min:1'],
            'segments.*.front_id' => ['required_with:segments', 'string', 'max:50', Rule::exists('shift_fronts', 'code')],
            'segments.*.crew_code' => ['required_with:segments', 'string', 'max:120', Rule::exists('shift_crews', 'code')],
            'segments.*.notes' => ['nullable', 'string', 'max:1000'],
            'previous_measurement' => ['nullable', 'array'],
            'previous_measurement.shift_id' => ['required_with:previous_measurement', 'integer', Rule::exists('shifts', 'id')],
            'previous_measurement.front_id' => ['required_with:previous_measurement', 'string', 'max:50', Rule::exists('shift_fronts', 'code')],
            'previous_measurement.crew_code' => ['nullable', 'string', 'max:120', Rule::exists('shift_crews', 'code')],
            'previous_measurement.measured_at' => ['nullable', 'date'],
            'previous_measurement.advance_meters' => ['required_with:previous_measurement', 'numeric', 'min:0'],
            'previous_measurement.measured_volume' => ['nullable', 'numeric', 'min:0'],
            'previous_measurement.comments' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'shift_code' => __('validation.attributes.shift_code'),
            'front_id' => __('validation.attributes.front_id'),
            'crew_name' => __('validation.attributes.crew_name'),
            'supervisor_name' => __('validation.attributes.supervisor_name'),
            'notes' => __('validation.attributes.notes'),
            'segments' => __('validation.attributes.segments'),
            'segments.*.front_id' => __('validation.attributes.front_id'),
            'segments.*.crew_code' => __('validation.attributes.crew_name'),
            'segments.*.notes' => __('validation.attributes.notes'),
        ];
    }
}
