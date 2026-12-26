<?php

namespace App\Services\Rbac;

use App\Models\RbacModule;
use App\Models\RbacPermission;
use App\Models\User;
use Illuminate\Support\Collection;

final class HakAksesService
{
    /**
     * Supported CRUD action keys.
     *
     * @var list<string>
     */
    public const AKSI = ['view', 'create', 'update', 'delete'];

    /**
     * Mapping from action key to database column.
     *
     * @var array<string, string>
     */
    public const KOLOM = [
        'view' => 'can_view',
        'create' => 'can_create',
        'update' => 'can_update',
        'delete' => 'can_delete',
    ];

    /**
     * Determine whether the user may perform an action on a module.
     */
    public function can(User $user, string $kodeModul, string $aksi): bool
    {
        if (! in_array($aksi, self::AKSI, true)) {
            return false;
        }

        $override = RbacPermission::query()
            ->where('user_id', $user->id)
            ->whereHas('module', fn ($query) => $query->where('kode', $kodeModul))
            ->first();

        if ($override) {
            return (bool) $override->{self::KOLOM[$aksi]};
        }

        return in_array($aksi, $this->defaultsForRole($user->role, $kodeModul), true);
    }

    /**
     * Get the default allowed actions for a role on a module.
     *
     * @return list<string>
     */
    public function defaultsForRole(string $role, string $kodeModul): array
    {
        if ($role === User::ROLE_ADMIN) {
            return self::AKSI;
        }

        $defaults = config('rbac.role_defaults.'.$role.'.'.$kodeModul, []);

        return array_values(array_intersect(self::AKSI, (array) $defaults));
    }

    /**
     * Build the effective permission matrix for a user across modules.
     *
     * @param  Collection<int, RbacModule>  $modules
     * @return array<int, array<string, bool>>
     */
    public function effectivePermissions(User $user, Collection $modules): array
    {
        $overrides = RbacPermission::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('rbac_module_id');

        $matrix = [];

        foreach ($modules as $module) {
            $override = $overrides->get($module->id);
            $defaults = $this->defaultsForRole($user->role, $module->kode);

            foreach (self::AKSI as $aksi) {
                $matrix[$module->id][$aksi] = $override
                    ? (bool) $override->{self::KOLOM[$aksi]}
                    : in_array($aksi, $defaults, true);
            }
        }

        return $matrix;
    }
}
