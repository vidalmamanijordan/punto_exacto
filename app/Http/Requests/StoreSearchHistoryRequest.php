<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSearchHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'nullable',
                'exists:users,id',
            ],
            'device_id' => [
                'nullable',
                'string',
                'max:255',
                'required_without:user_id',
            ],
            'place_id' => [
                'nullable',
                'exists:places,id',
            ],
            'search_text' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'El usuario seleccionado no existe.',
            'device_id.required_without' => 'Se requiere un usuario o un identificador de dispositivo.',

            'place_id.required' => 'Debe seleccionar un lugar.',
            'place_id.exists' => 'El lugar seleccionado no existe.',

            'search_text.required' => 'El texto de búsqueda es obligatorio.',
            'search_text.string' => 'El texto de búsqueda debe ser una cadena de texto.',
            'search_text.max' => 'El texto de búsqueda no puede superar los 255 caracteres.',
        ];
    }
}
