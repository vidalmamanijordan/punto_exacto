<?php

namespace App\Models\Support;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_UNCONFIRMED = 'unconfirmed';

    public const RESOLVED_BY_AI = 'ai';
    public const RESOLVED_BY_STAFF = 'staff';

    public const STATUS_AWAITING_USER = 'awaiting_user';

    protected $fillable = [
        'code',
        'incident_type_id',
        'area_id',
        'guide_id',
        'member_id',
        'directory_person_id',
        'device_id',
        'subject',
        'message',
        'status',
        'resolved_by',
        'user_confirmed',
        'assigned_to',
        'dni_photo_path',
        'ai_answered_at',
        'escalated_at',
        'auto_close_at',
        'resolved_at',
        'closed_at',
    ];

    protected $hidden = [
        'dni_photo_path',
    ];

    protected function casts(): array
    {
        return [
            'user_confirmed' => 'boolean',
            'ai_answered_at' => 'datetime',
            'escalated_at' => 'datetime',
            'auto_close_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return sprintf('INC-%s-%06d', now()->format('Y'), $id);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(IncidentType::class, 'incident_type_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(Guide::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(DirectoryPerson::class, 'directory_person_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function events(): HasMany
    {
        return $this->hasMany(IncidentEvent::class)->orderBy('created_at')->orderBy('id');
    }
}
