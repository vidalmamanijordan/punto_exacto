<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class IncidentEvent extends Model
{
    // Solo tiene created_at
    public const UPDATED_AT = null;

    public const TYPE_CREATED = 'created';
    public const TYPE_AI_ANSWERED = 'ai_answered';
    public const TYPE_USER_CONFIRMED = 'user_confirmed';
    public const TYPE_USER_REJECTED = 'user_rejected';
    public const TYPE_ESCALATED = 'escalated';
    public const TYPE_ASSIGNED = 'assigned';
    public const TYPE_STAFF_REPLY = 'staff_reply';
    public const TYPE_STATUS_CHANGED = 'status_changed';
    public const TYPE_AUTO_CLOSED = 'auto_closed';
    public const TYPE_CLOSED = 'closed';
    public const TYPE_PHOTO_UPLOADED = 'photo_uploaded';
    public const TYPE_PHOTO_VIEWED = 'photo_viewed';
    public const TYPE_PHOTO_PURGED = 'photo_purged';

    protected $fillable = [
        'incident_id',
        'type',
        'actor_type',
        'actor_id',
        'body',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Bitácora de auditoría: no se modifica ni se borra desde la aplicación
        static::updating(function () {
            throw new LogicException('Los eventos de una incidencia no se pueden modificar.');
        });

        static::deleting(function () {
            throw new LogicException('Los eventos de una incidencia no se pueden eliminar.');
        });
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
