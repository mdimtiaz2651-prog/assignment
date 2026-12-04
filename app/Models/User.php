<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_SUPERVISOR = 'supervisor';

    public const ROLE_RESEARCHER = 'researcher';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'supervisor_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    public function researchers(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id');
    }

    public function researchItems(): HasMany
    {
        return $this->hasMany(ResearchItem::class, 'researcher_id');
    }

    public function createdResearchItems(): HasMany
    {
        return $this->hasMany(ResearchItem::class, 'created_by');
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(ProgressLog::class);
    }

    public function papers(): HasMany
    {
        return $this->hasMany(Paper::class, 'added_by');
    }

    public function loginOtp(): HasOne
    {
        return $this->hasOne(LoginOtp::class);
    }

    public function isSupervisor(): bool
    {
        return $this->role === self::ROLE_SUPERVISOR;
    }

    public function isResearcher(): bool
    {
        return $this->role === self::ROLE_RESEARCHER;
    }

    public function supervises(User $researcher): bool
    {
        return $this->isSupervisor() && $researcher->supervisor_id === $this->getKey();
    }
}
