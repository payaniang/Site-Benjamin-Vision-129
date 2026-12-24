<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Post extends Model
{
    protected $fillable = [
        'title',
        'body',
        'type',
        'media_path',
        'published_at',
        'created_by',
    ];

    protected $casts = ['published_at' => 'datetime'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function media(): HasMany
    {
        return $this->hasMany(PostMedia::class)->orderBy('id');
    }

    public function mediaItems(): Collection
    {
        $items = collect();

        if ($this->media_path) {
            $items->push([
                'id' => null,
                'file_path' => $this->media_path,
                'original_name' => basename(str_replace('\\', '/', $this->media_path)),
            ]);
        }

        return $items->concat($this->media->map(fn (PostMedia $media) => [
            'id' => $media->id,
            'file_path' => $media->file_path,
            'original_name' => $media->original_name,
        ]))->values();
    }
}
