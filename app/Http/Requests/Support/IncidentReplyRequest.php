<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class IncidentReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['body' => 'respuesta'];
    }
}
