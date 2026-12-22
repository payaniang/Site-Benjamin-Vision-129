<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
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

    public function phases()
    {
        return $this->hasMany(EventPhase::class)
            ->orderByRaw("CASE phase WHEN 'avant' THEN 1 WHEN 'pendant' THEN 2 WHEN 'apres' THEN 3 ELSE 4 END");
    }
}
