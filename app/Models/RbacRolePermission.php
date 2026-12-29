<?php

namespace App\Models;

use App\Services\Rbac\HakAksesService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RbacRolePermission extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role',
        'rbac_module_id',
        'can_view',
        'can_create',
        'can_update',
        'can_delete',
    ];

    /**
     * Flush cached role permissions whenever a record changes.
     */
    protected static function booted(): void
    {
        static::saved(function (self $permission): void {
            app(HakAksesService::class)->flushRoleCache($permission->role);
        });

        static::deleted(function (self $permission): void {
            app(HakAksesService::class)->flushRoleCache($permission->role);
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
            'can_view' => 'boolean',
            'can_create' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
        ];
    }

    /**
     * Get the RBAC module for this role permission.
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(RbacModule::class, 'rbac_module_id');
    }
}
