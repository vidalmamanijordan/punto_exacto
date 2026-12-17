<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Mismas reglas que AiChatRequest
            'message' => ['required', 'string', 'min:2', 'max:500'],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],

            // Nuevos y opcionales: la app antigua no los envía
            'session_id' => ['nullable', 'uuid'],
            'device_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'El mensaje es obligatorio.',
            'message.string' => 'El mensaje debe ser texto.',
            'message.min' => 'El mensaje debe tener al menos :min caracteres.',
            'message.max' => 'El mensaje no puede superar los :max caracteres.',

            'campus_id.integer' => 'El campus seleccionado no es válido.',
            'campus_id.exists' => 'El campus seleccionado no existe.',

            'session_id.uuid' => 'La sesión de chat no es válida.',
            'device_id.max' => 'El identificador del dispositivo es demasiado largo.',
        ];
    }
}
