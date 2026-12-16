<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class IncidentAssignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return ['assigned_to' => 'responsable'];
    }
}
