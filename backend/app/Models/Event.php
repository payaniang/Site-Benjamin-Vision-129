<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    protected $fillable = [
        'title',
        'description',
        'location',
        'starts_at',
        'ends_at',
        'poster_path',
        'media_path',
        'media_type',
        'media_name',
        'media_url',
    ];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function status(): string
    {
        $today = now()->startOfDay();
        $startDate = $this->starts_at->copy()->startOfDay();

        if ($today->lt($startDate)) {
            return 'upcoming';
        }

        $endDate = ($this->ends_at ?? $this->starts_at)->copy()->startOfDay();

        return $today->lte($endDate) ? 'ongoing' : 'past';
    }

    public function statusLabel(): string
    {
        return match ($this->status()) {
            'upcoming' => 'À VENIR',
            'ongoing' => 'EN COURS',
            default => 'PASSÉ',
        };
    }

    public function phases()
    {
        return $this->hasMany(EventPhase::class)
            ->orderByRaw("CASE phase WHEN 'avant' THEN 1 WHEN 'pendant' THEN 2 WHEN 'apres' THEN 3 ELSE 4 END");
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
