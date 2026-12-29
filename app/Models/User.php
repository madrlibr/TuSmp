<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Rbac\HakAksesService;
use App\Support\AvatarImageHelper;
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
        'password_plain',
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
     * Get the optimized lightweight thumbnail URL for table/avatar list rendering.
     */
    public function avatarThumbUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        $thumbPath = AvatarImageHelper::resolveThumbPath($this->avatar);

        return asset('storage/'.ltrim($thumbPath, '/'));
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
     * Get the student profile associated with this user account.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    /**
     * Get the per-user RBAC permission overrides.
     */
    public function rbacPermissions(): HasMany
    {
        return $this->hasMany(RbacPermission::class);
    }

    /**
     * Determine whether the user may perform an RBAC action (or any of multiple actions) on a module.
     *
     * @param  string|list<string>  $aksi
     */
    public function canAksesModul(string $kodeModul, string|array $aksi = 'view'): bool
    {
        $service = app(HakAksesService::class);

        if (is_array($aksi)) {
            return $service->canAny($this, $kodeModul, $aksi);
        }

        if (str_contains($aksi, '|')) {
            return $service->canAny($this, $kodeModul, explode('|', $aksi));
        }

        return $service->can($this, $kodeModul, $aksi);
    }

    /**
     * Get the student's submitted documents.
     */
    public function documentSubmissions(): HasMany
    {
        return $this->hasMany(StudentDocumentSubmission::class, 'user_id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'password_plain',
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
            'password_plain' => 'encrypted',
        ];
    }
}
