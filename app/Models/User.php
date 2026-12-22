<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'password', 'first_name', 'last_name', 'phone',
    'birthdate', 'gender', 'address', 'bio', 'avatar_path',
    'notify_email', 'notify_sms', 'notify_push', 'notify_promos',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthdate' => 'date',
            'phone_verified_at' => 'datetime',
            'identity_verified_at' => 'datetime',
            'blocked_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'notify_email' => 'boolean',
            'notify_sms' => 'boolean',
            'notify_push' => 'boolean',
            'notify_promos' => 'boolean',
        ];
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function bets(): HasMany
    {
        return $this->hasMany(Bet::class);
    }

    public function streams(): BelongsToMany
    {
        return $this->belongsToMany(Stream::class, 'bets')
            ->distinct()
            ->orderByDesc('streams.start_at');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(RoomComment::class);
    }

    public function initials(): string
    {
        $source = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

        if ($source === '') {
            $source = $this->name;
        }

        $parts = preg_split('/\s+/', trim($source)) ?: [];

        return mb_strtoupper(mb_substr(($parts[0] ?? '').($parts[1] ?? ''), 0, 2)) ?: 'US';
    }

    public function displayName(): string
    {
        $source = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

        return $source !== '' ? $source : $this->name;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }
}
