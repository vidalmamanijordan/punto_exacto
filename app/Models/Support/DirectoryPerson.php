<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectoryPerson extends Model
{
    protected $table = 'directory_people';

    protected $fillable = [
        'type',
        'code',
        'full_name',
        'username',
        'institutional_email',
        'document_number',
        'phone',
        'birth_date',
        'religion',
        'sex',
        'country',
        'contract_mode',
        'study_mode',
        'campus',
        'faculty',
        'program',
        'cycle',
        'group_name',
        'enrolled_at',
        'is_active',
        'last_import_id'
    ];

    /**
     * Estos campos nunca salen en toArray()/JSON por accidente.
     */
    protected $hidden = [
        'document_number',
        'phone',
        'birth_date',
        'religion',
    ];

    protected function casts(): array
    {
        return [
            'document_number' => 'encrypted',
            'phone' => 'encrypted',
            'birth_date' => 'encrypted',
            'religion' => 'encrypted',
            'enrolled_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function lastImport(): BelongsTo
    {
        return $this->belongsTo(DirectoryImport::class, 'last_import_id');
    }

    /**
     * Documento enmascarado para listados: "•••••951".
     */
    public function maskedDocument(): ?string
    {
        $document = $this->document_number;

        if (! $document) {
            return null;
        }
        return str_repeat('•', max(strlen($document) - 3, 0)) . substr($document, -3);
    }
}
