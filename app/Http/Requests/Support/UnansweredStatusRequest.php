<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class UnansweredStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso se valida en la ruta
    }

    public function rules(): array
    {
        return [
            'normalized' => ['required', 'string', 'max:500'],
            'status'     => ['required', 'in:pending,handled,ignored'],
            'guide_id'   => ['nullable', 'integer', 'exists:guides,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'normalized.required' => 'Falta la pregunta que se quiere actualizar.',
            'status.required'     => 'Indica el nuevo estado.',
            'status.in'           => 'El estado debe ser pending, handled o ignored.',
            'guide_id.exists'     => 'La guía seleccionada no existe.',
        ];
    }
}
