<?php

namespace App\Models\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectoryImport extends Model
{
    protected $table = 'directory_imports';

    protected $fillable = [
        'type',
        'file_name',
        'status',
        'total_rows',
        'created_count',
        'updated_count',
        'skipped_count',
        'error_count',
        'errors',
        'imported_by',
        'started_at',
        'finished_at'
    ];

    protected function casts(): array
    {
        return [
            'errors' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime'
        ];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
