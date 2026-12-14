<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(['all', 'student', 'teacher'])],
            'status' => ['required', Rule::in(['draft', 'published'])],

            'trigger_phrases' => ['nullable', 'array', 'max:30'],
            'trigger_phrases.*' => ['string', 'max:150'],

            'steps' => ['required', 'array', 'min:1', 'max:30'],
            'steps.*.title' => ['nullable', 'string', 'max:255'],
            'steps.*.content' => ['required', 'string', 'max:5000'],
        ];
    }
}
