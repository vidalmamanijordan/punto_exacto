<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso se valida en la ruta
    }

    public function rules(): array
    {
        return [
            'from'    => ['nullable', 'date_format:Y-m-d'],
            'to'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.date_format'    => 'La fecha inicial debe tener el formato AAAA-MM-DD.',
            'to.date_format'      => 'La fecha final debe tener el formato AAAA-MM-DD.',
            'to.after_or_equal'   => 'La fecha final no puede ser anterior a la inicial.',
            'area_id.integer'     => 'El área no es válida.',
            'area_id.exists'      => 'El área seleccionada no existe.',
        ];
    }
}
