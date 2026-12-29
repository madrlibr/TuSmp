<?php

namespace App\Models;

use App\Services\Rbac\HakAksesService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RbacPermission extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'rbac_module_id',
        'can_view',
        'can_create',
        'can_update',
        'can_delete',
    ];

    /**
     * Flush cached user permissions whenever an override changes.
     */
    protected static function booted(): void
    {
        static::saved(function (self $permission): void {
            app(HakAksesService::class)->flushUserCache((int) $permission->user_id);
        });

        static::deleted(function (self $permission): void {
            app(HakAksesService::class)->flushUserCache((int) $permission->user_id);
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
     * Get the user that owns this permission override.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the RBAC module for this permission override.
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(RbacModule::class, 'rbac_module_id');
    }
}
