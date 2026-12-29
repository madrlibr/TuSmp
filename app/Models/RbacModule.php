<?php

namespace App\Models;

use App\Services\Rbac\HakAksesService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RbacModule extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'grup',
        'deskripsi',
        'urutan',
        'is_active',
    ];

    /**
     * Flush RBAC cache when module metadata or active state changes.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            app(HakAksesService::class)->flushAllCache();
        });

        static::deleted(function (): void {
            app(HakAksesService::class)->flushAllCache();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include active RBAC modules.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to order modules by display order.
     */
    public function scopeTerurut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    /**
     * Get the user permission overrides for this module.
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(RbacPermission::class, 'rbac_module_id');
    }

    /**
     * Get the role-level default permission overrides for this module.
     */
    public function rolePermissions(): HasMany
    {
        return $this->hasMany(RbacRolePermission::class, 'rbac_module_id');
    }
}
