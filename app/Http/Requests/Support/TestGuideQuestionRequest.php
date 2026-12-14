<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestGuideQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:300'],
            'audience' => ['nullable', Rule::in(['all', 'student', 'teacher'])],
            'include_drafts' => ['nullable', 'boolean'],
        ];
    }
}
