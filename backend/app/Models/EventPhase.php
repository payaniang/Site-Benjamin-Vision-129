<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventPhase extends Model
{
    protected $fillable = [
        'event_id',
        'phase',
        'notes',
        'report',
        'observations',
        'document_path',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(EventPhaseMedia::class);
    }
}
