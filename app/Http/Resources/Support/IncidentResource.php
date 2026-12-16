<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'subject' => $this->subject,
            'message' => $this->message,
            'status' => $this->status,
            'resolved_by' => $this->resolved_by,
            'user_confirmed' => $this->user_confirmed,
            'type' => $this->whenLoaded('type', fn() => [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'handling_mode' => $this->type->handling_mode,
            ]),
            'area' => $this->whenLoaded('area', fn() => [
                'id' => $this->area->id,
                'name' => $this->area->name,
            ]),
            'assignee' => $this->whenLoaded('assignee', fn() => $this->assignee ? [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
            ] : null),
            'requester' => $this->whenLoaded('person', fn() => $this->requester()),
            'has_account' => $this->member_id !== null,
            'has_photo' => ! empty($this->dni_photo_path),
            'events' => IncidentEventResource::collection($this->whenLoaded('events')),
            'ai_answered_at' => $this->ai_answered_at,
            'escalated_at' => $this->escalated_at,
            'resolved_at' => $this->resolved_at,
            'closed_at' => $this->closed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Datos mínimos del solicitante. El documento va siempre enmascarado.
     */
    private function requester(): ?array
    {
        $person = $this->person;

        if (! $person) {
            return null;
        }

        $attributes = $person->getAttributes();

        return [
            'name' => $attributes['full_name'] ?? $attributes['name'] ?? null,
            'type' => $attributes['type'] ?? null,
            'code' => $attributes['code'] ?? null,
            'document' => $person->maskedDocument(),
        ];
    }
}
