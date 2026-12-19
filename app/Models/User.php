<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    // Dentro de $fillable en User.php:
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'specialty',
        'role',
        'is_active',
        'last_logout_at',
        'two_factor_code',
        'two_factor_expires_at',
        'email_verified_at',
    ];

    // Dentro de casts() en User.php:
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_logout_at' => 'datetime',
            'two_factor_expires_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === \App\Enums\UserRole::Admin;
    }

    public function isTechnician(): bool
    {
        return $this->role === \App\Enums\UserRole::Technician;
    }
}
