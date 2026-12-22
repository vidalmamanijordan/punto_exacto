<?php

namespace App\Models\Support;

use App\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnansweredQuestion extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_HANDLED = 'handled';
    public const STATUS_IGNORED = 'ignored';

    protected $fillable = [
        'member_id',
        'campus_id',
        'device_id',
        'message',
        'normalized',
        'status',
        'guide_id',
        'handled_at',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(Guide::class);
    }
}
