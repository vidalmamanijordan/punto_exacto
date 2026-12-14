<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $area = $this->route('area');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('areas', 'name')->ignore($area)],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('areas', 'code')->ignore($area)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
