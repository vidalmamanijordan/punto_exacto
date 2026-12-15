<?php

namespace App\Http\Resources\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DirectoryImportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'file_name' => $this->file_name,
            'status' => $this->status,
            'total_rows' => $this->total_rows,
            'created_count' => $this->created_count,
            'updated_count' => $this->updated_count,
            'skipped_count' => $this->skipped_count,
            'error_count' => $this->error_count,
            'errors' => $this->errors,
            'importer_name' => $this->whenLoaded('importer', fn() => $this->importer?->name),
            'started_at' => $this->started_at,
            'finished_at' => $this->finished_at,
        ];
    }
}
