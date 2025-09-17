<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_APPROVER = 'approver';
    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function getRoles(): array
    {
        return [
            self::ROLE_USER,
            self::ROLE_APPROVER,
            self::ROLE_ADMIN,
        ];
    }

    public function travelRequests(): HasMany
    {
        return $this->hasMany(TravelRequest::class);
    }

    public function requestedTravels(): HasMany
    {
        return $this->hasMany(TravelRequest::class, 'user_id');
    }

    public function travelsAsTraveler(): HasMany
    {
        return $this->hasMany(TravelRequest::class, 'traveler_id');
    }

    public function approvedRequests(): HasMany
    {
        return $this->hasMany(TravelRequest::class, 'approved_by');
    }

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function isApprover(): bool
    {
        return $this->role === self::ROLE_APPROVER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function canApproveRequests(): bool
    {
        return in_array($this->role, [self::ROLE_APPROVER, self::ROLE_ADMIN]);
    }

    public function canManageUsers(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
