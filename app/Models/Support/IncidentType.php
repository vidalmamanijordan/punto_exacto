<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncidentType extends Model
{
    protected $table = 'incident_types';

    protected $fillable = [
        'area_id',
        'guide_id',
        'name',
        'code',
        'description',
        'handling_mode',
        'audience',
        'requires_identity',
        'requires_photo',
        'trigger_phrases',
        'confirmation_message',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'trigger_phrases' => 'array',
            'requires_identity' => 'boolean',
            'requires_photo' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(Guide::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }
}
