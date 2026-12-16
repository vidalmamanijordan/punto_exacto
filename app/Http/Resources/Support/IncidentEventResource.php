<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'actor_type' => $this->actor_type,
            'actor_name' => $this->actor_name,
            'body' => $this->body,
            'meta' => $this->meta,
            'created_at' => $this->created_at,
        ];
    }
}
