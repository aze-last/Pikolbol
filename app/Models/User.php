<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'phone', 'email', 'avatar_path', 'pending_email', 'pending_email_token', 'pending_email_expires_at', 'two_factor_secret', 'two_factor_confirmed_at', 'password', 'role', 'skill_level', 'is_active', 'staff_notes', 'blocked_at', 'blocked_reason'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'pending_email_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'pending_email_expires_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'blocked_at' => 'datetime',
            'skill_level' => 'float',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function openPlaySignups(): HasMany
    {
        return $this->hasMany(OpenPlaySignup::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStaffOrAdmin(): bool
    {
        return in_array($this->role, [UserRole::Staff, UserRole::Admin], true);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path !== null && $this->avatar_path !== ''
            ? Storage::disk('public')->url($this->avatar_path)
            : null;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }
}
