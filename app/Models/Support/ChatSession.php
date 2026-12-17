<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    use HasUuids;

    public const STATE_IDLE = 'idle';
    public const STATE_AWAITING_CODE = 'awaiting_code';
    public const STATE_AWAITING_PHOTO = 'awaiting_photo';
    public const STATE_AWAITING_CONFIRMATION = 'awaiting_confirmation';

    // Minutos de inactividad antes de que la conversación caduque
    public const TTL_MINUTES = 30;

    protected $fillable = [
        'member_id',
        'device_id',
        'state',
        'incident_type_id',
        'incident_id',
        'directory_person_id',
        'context',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function extend(): void
    {
        $this->expires_at = now()->addMinutes(self::TTL_MINUTES);
    }
}
