<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class GoogleLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_token'    => ['required', 'string', 'max:4096'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_token.required' => 'Falta el token de Google.',
            'id_token.string'   => 'El token de Google no es válido.',
            'id_token.max'      => 'El token de Google no es válido.',
            'device_name.max'   => 'El nombre del dispositivo es demasiado largo.',
        ];
    }
}
