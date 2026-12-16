<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'area_id' => ['required', 'integer', 'exists:areas,id'],

            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('incident_types', 'name')
                    ->where('area_id', $this->input('area_id'))
                    ->ignore($this->route('incidentType')),
            ],

            'description' => ['nullable', 'string', 'max:2000'],
            'handling_mode' => ['required', Rule::in(['ai_first', 'staff_only'])],

            'guide_id' => [
                Rule::requiredIf(fn() => $this->input('handling_mode') === 'ai_first'),
                'nullable',
                'integer',
                'exists:guides,id',
            ],

            'audience' => ['required', Rule::in(['all', 'student', 'teacher'])],
            'requires_identity' => ['required', 'boolean'],
            'requires_photo' => ['required', 'boolean'],

            'trigger_phrases' => ['nullable', 'array', 'max:30'],
            'trigger_phrases.*' => ['string', 'max:150'],

            'confirmation_message' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe un tipo con este nombre en esta área.',
            'guide_id.required' => 'Elige la guía que usará el asistente.',
        ];
    }
}
