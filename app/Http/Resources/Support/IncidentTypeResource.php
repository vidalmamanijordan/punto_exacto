<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'area_id' => $this->area_id,
            'guide_id' => $this->guide_id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'handling_mode' => $this->handling_mode,
            'audience' => $this->audience,
            'requires_identity' => $this->requires_identity,
            'requires_photo' => $this->requires_photo,
            'trigger_phrases' => $this->trigger_phrases ?? [],
            'confirmation_message' => $this->confirmation_message,
            'is_active' => $this->is_active,
            'area' => $this->whenLoaded('area', fn() => [
                'id' => $this->area->id,
                'name' => $this->area->name,
                'code' => $this->area->code,
            ]),
            'guide' => $this->whenLoaded('guide', fn() => $this->guide ? [
                'id' => $this->guide->id,
                'title' => $this->guide->title,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
