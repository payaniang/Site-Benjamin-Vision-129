<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;

class MembershipApplication extends Model
{
    protected $fillable = ['first_name', 'last_name', 'age', 'phone', 'city', 'status', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function setPhoneAttribute(string $phone): void
    {
        $this->attributes['phone'] = PhoneNumber::normalize($phone);
    }
}
