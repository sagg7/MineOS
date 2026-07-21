<?php

namespace App\Http\Requests\Operations;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreShiftBlastingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'blast_hole_count' => ['required', 'integer', 'min:0'],
            'blast_hole_type' => [
                'required',
                'string',
                Rule::in(['avance', 'tumbe']),
            ],
            'loaded_hole_count' => ['required', 'integer', 'min:0', 'lte:blast_hole_count'],
            'fired' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'file', 'max:10240'],
            'client_revision' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('fired') && (int) $this->input('loaded_hole_count', 0) < 1) {
                $validator->errors()->add('fired', __('api.shift.blasting_fired_requires_loaded'));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'loaded_hole_count.lte' => __('api.shift.blasting_loaded_exceeds_drilled'),
        ];
    }
}
