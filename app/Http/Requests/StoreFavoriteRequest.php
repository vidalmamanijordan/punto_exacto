<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFavoriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'exists:users,id'],
            'device_id' => [
                'nullable',
                'string',
                'max:255',
                'required_without:user_id',
            ],
            'place_id' => [
                'required',
                'exists:places,id',
                Rule::unique('favorites')->where(function ($query) {
                    return $this->user_id
                        ? $query->where('user_id', $this->user_id)
                        : $query->where('device_id', $this->device_id);
                }),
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
            'place_id.unique' => 'Este lugar ya se encuentra registrado como favorito para el usuario seleccionado.',
        ];
    }
}
