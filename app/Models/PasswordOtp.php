<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PasswordOtp extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'otp_hash',
        'reset_token_hash',
        'attempts',
        'expires_at',
        'verified_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'otp_hash',
        'reset_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isLocked(): bool
    {
        return $this->attempts >= 3;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
