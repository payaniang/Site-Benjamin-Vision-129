<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostMedia extends Model
{
    protected $fillable = [
        'file_path',
        'original_name',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
