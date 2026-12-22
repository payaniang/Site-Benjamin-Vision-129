<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Member extends Model
{
    protected $fillable = [
        'first_name',
        'last_name',
        'age',
        'phone',
        'city',
        'commission_id',
        'password',
        'profile_photo_path',
        'must_change_password',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function setPhoneAttribute(string $phone): void
    {
        $this->attributes['phone'] = PhoneNumber::normalize($phone);
    }

    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class);
    }
}
