<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'full_name',
        'email',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(Agenda::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function finSetting(): HasOne
    {
        return $this->hasOne(FinSetting::class);
    }

    public function finAccounts(): HasMany
    {
        return $this->hasMany(FinAccount::class);
    }

    public function finTransactions(): HasMany
    {
        return $this->hasMany(FinTransaction::class);
    }

    public function finAssets(): HasMany
    {
        return $this->hasMany(FinAsset::class);
    }

    public function finLiabilities(): HasMany
    {
        return $this->hasMany(FinLiability::class);
    }

    public function finSnapshots(): HasMany
    {
        return $this->hasMany(FinSnapshot::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPimpinan(): bool
    {
        return in_array($this->role, ['pimpinan', 'guest'], true);
    }

    public function isAnggota(): bool
    {
        return in_array($this->role, ['anggota', 'member'], true);
    }

    public function canManageTeamReports(): bool
    {
        return in_array($this->role, ['admin', 'anggota', 'member'], true);
    }

    public function canManageAgendas(): bool
    {
        return in_array($this->role, ['admin', 'pimpinan', 'guest', 'anggota', 'member'], true);
    }

    public function canViewDashboard(): bool
    {
        return in_array($this->role, ['admin', 'pimpinan', 'guest', 'anggota', 'member'], true);
    }

    public function displayName(): string
    {
        return $this->full_name ?: $this->name ?: $this->username;
    }
}
