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
            'shift_code' => ['required', 'string', 'max:20'],
            'front_id' => ['required', 'string', 'max:50', Rule::exists('shift_fronts', 'code')],
            'crew_name' => ['required', 'string', 'max:120', Rule::exists('shift_crews', 'code')],
            'supervisor_name' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
        ];
    }
}
