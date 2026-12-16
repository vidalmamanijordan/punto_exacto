<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class IncidentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:in_progress,closed'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
