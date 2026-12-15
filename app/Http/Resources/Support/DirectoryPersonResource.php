<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DirectoryPersonResource extends JsonResource
{
    /**
     * Solo datos necesarios para el listado. Celular, fecha de nacimiento
     * y religión NO se exponen; el documento va enmascarado.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'code' => $this->code,
            'full_name' => $this->full_name,
            'username' => $this->username,
            'institutional_email' => $this->institutional_email,
            'sex' => $this->sex,
            'country' => $this->country,
            'contract_mode' => $this->contract_mode,
            'study_mode' => $this->study_mode,
            'campus' => $this->campus,
            'faculty' => $this->faculty,
            'program' => $this->program,
            'cycle' => $this->cycle,
            'group_name' => $this->group_name,
            'enrolled_at' => $this->enrolled_at,
            'is_active' => $this->is_active,
            'document_masked' => $this->maskedDocument(),
        ];
    }
}
