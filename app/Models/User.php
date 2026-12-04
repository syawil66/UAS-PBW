<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * "is_admin" is deliberately *not* mass assignable so that user supplied
     * input (registration, profile forms, API payloads, ...) can never grant
     * administrative privileges. Use markAsAdmin()/revokeAdmin() from trusted
     * code (seeders, artisan commands) instead.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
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
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Determine whether the user may access administrative screens.
     */
    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    /**
     * Grant administrative privileges.
     *
     * Only call this from trusted code paths (seeders, console commands).
     */
    public function markAsAdmin(): static
    {
        $this->forceFill(['is_admin' => true])->save();

        return $this;
    }

    /**
     * Revoke administrative privileges.
     */
    public function revokeAdmin(): static
    {
        $this->forceFill(['is_admin' => false])->save();

        return $this;
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
