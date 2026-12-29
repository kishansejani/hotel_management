<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

class Customer extends Authenticatable
{
    protected $fillable = [
        'name', 'phone', 'email', 'address', 'city', 'state', 'pincode',
        'profile_photo', 'otp_code', 'otp_expires_at',
    ];

    protected $hidden = ['otp_code', 'remember_token'];

    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
        ];
    }

    public function slots(): HasMany
    {
        return $this->hasMany(TableSlot::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->profile_photo || ! Storage::disk('public')->exists($this->profile_photo)) {
            return null;
        }

        return Storage::disk('public')->url($this->profile_photo);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: ('Guest ' . substr($this->phone, -4));
    }
}
