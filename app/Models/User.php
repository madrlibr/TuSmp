<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_GURU = 'guru';
    public const ROLE_TENDIK = 'tendik';
    public const ROLE_SISWA = 'siswa';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_GURU,
        self::ROLE_TENDIK,
        self::ROLE_SISWA,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
    ];

    /**
     * Get the public URL of the user's uploaded avatar, if any.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/'.ltrim($this->avatar, '/')) : null;
    }

    /**
     * Get two-character uppercase initials for fallback avatar badges.
     */
    public function initials(): string
    {
        return strtoupper(mb_substr($this->name, 0, 2));
    }

    /**
     * Determine whether the user has any of the given roles.
     */
    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    /**
     * Get the dashboard route name corresponding to the user's role.
     */
    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_GURU => 'guru.dashboard',
            self::ROLE_TENDIK => 'tendik.dashboard',
            default => 'siswa.dashboard',
        };
    }

    /**
     * Get the human-readable role label.
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_GURU => 'Guru',
            self::ROLE_TENDIK => 'Tendik',
            self::ROLE_SISWA => 'Siswa',
            default => ucfirst((string) $this->role),
        };
    }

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
}
