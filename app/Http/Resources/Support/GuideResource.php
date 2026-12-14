<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GuideResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'area_id' => $this->area_id,
            'title' => $this->title,
            'summary' => $this->summary,
            'audience' => $this->audience,
            'status' => $this->status,
            'trigger_phrases' => $this->trigger_phrases ?? [],
            'steps_count' => $this->whenCounted('steps'),
            'area' => $this->whenLoaded('area', fn() => [
                'id' => $this->area->id,
                'name' => $this->area->name,
                'code' => $this->area->code,
            ]),
            'steps' => $this->whenLoaded('steps', fn() => $this->steps->map(fn($step) => [
                'id' => $step->id,
                'position' => $step->position,
                'title' => $step->title,
                'content' => $step->content,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
