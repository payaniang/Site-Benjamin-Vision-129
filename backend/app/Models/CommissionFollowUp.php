<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionFollowUp extends Model
{
    protected $fillable = [
        'commission_id',
        'commission_name',
        'user_id',
        'author_name',
        'title',
        'report',
        'observations',
        'attachment_path',
        'attachment_name',
    ];

    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
