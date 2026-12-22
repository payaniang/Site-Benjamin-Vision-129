<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commission extends Model
{
    protected $fillable = ['name', 'description', 'responsible'];

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(CommissionFollowUp::class);
    }
}
