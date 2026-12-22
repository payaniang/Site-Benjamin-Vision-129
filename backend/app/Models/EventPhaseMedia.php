<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventPhaseMedia extends Model
{
    protected $fillable = [
        'event_phase_id',
        'media_type',
        'file_path',
        'original_name',
    ];

    public function phase(): BelongsTo
    {
        return $this->belongsTo(EventPhase::class, 'event_phase_id');
    }
}
