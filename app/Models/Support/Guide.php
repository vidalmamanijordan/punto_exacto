<?php

namespace App\Models\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guide extends Model
{
    protected $table = 'guides';

    protected $fillable = [
        'area_id',
        'title',
        'summary',
        'audience',
        'trigger_phrases',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'trigger_phrases' => 'array',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(GuideStep::class)->orderBy('position');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
