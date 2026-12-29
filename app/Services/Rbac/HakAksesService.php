<?php

namespace App\Services\Rbac;

use App\Models\RbacModule;
use App\Models\RbacPermission;
use App\Models\RbacRolePermission;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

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
     * Roles whose baseline permissions can be customized at the role level.
     *
     * @var list<string>
     */
    public const EDITABLE_ROLES = [
        User::ROLE_GURU,
        User::ROLE_TENDIK,
        User::ROLE_SISWA,
    ];

    /**
     * Cached module lookup keyed by kode.
     *
     * @var array<string, array{id: int, is_active: bool}>|null
     */
    private ?array $modulesByKode = null;

    /**
     * Cached user permission overrides keyed by user_id and rbac_module_id.
     *
     * @var array<int, array<int, array<string, bool>>>
     */
    private array $userOverrides = [];

    /**
     * Cached role permission overrides keyed by role and rbac_module_id.
     *
     * @var array<string, array<int, array<string, bool>>>
     */
    private array $roleOverrides = [];

    /**
     * Determine whether the user may perform an action on a module.
     */
    public function can(User $user, string $kodeModul, string $aksi): bool
    {
        if (! in_array($aksi, self::AKSI, true)) {
            return false;
        }

        $module = $this->getModulesByKode()[$kodeModul] ?? null;

        if ($module !== null && ! $module['is_active']) {
            return false;
        }

        if ($module !== null && $user->exists) {
            $overrides = $this->getUserOverrides((int) $user->id);

            if (isset($overrides[$module['id']])) {
                return $overrides[$module['id']][$aksi];
            }
        }

        return in_array($aksi, $this->defaultsForRole((string) $user->role, $kodeModul), true);
    }

    /**
     * Determine whether the user may perform at least one of the given actions on a module.
     *
     * @param  list<string>  $daftarAksi
     */
    public function canAny(User $user, string $kodeModul, array $daftarAksi): bool
    {
        foreach ($daftarAksi as $aksi) {
            if ($this->can($user, $kodeModul, trim($aksi))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the effective default allowed actions for a role on a module
     * (database role override first, falling back to config defaults).
     *
     * @return list<string>
     */
    public function defaultsForRole(string $role, string $kodeModul): array
    {
        if ($role === User::ROLE_ADMIN) {
            return self::AKSI;
        }

        $module = $this->getModulesByKode()[$kodeModul] ?? null;

        if ($module !== null) {
            $roleMatrix = $this->getRoleOverrides($role);

            if (isset($roleMatrix[$module['id']])) {
                $allowed = [];
                foreach (self::AKSI as $aksi) {
                    if ($roleMatrix[$module['id']][$aksi]) {
                        $allowed[] = $aksi;
                    }
                }

                return $allowed;
            }
        }

        return $this->configDefaultsForRole($role, $kodeModul);
    }

    /**
     * Get the built-in config default allowed actions for a role on a module.
     *
     * @return list<string>
     */
    public function configDefaultsForRole(string $role, string $kodeModul): array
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
        $overrides = $user->exists ? $this->getUserOverrides((int) $user->id) : [];
        $matrix = [];

        foreach ($modules as $module) {
            $override = $overrides[$module->id] ?? null;
            $defaults = $this->defaultsForRole((string) $user->role, $module->kode);

            foreach (self::AKSI as $aksi) {
                $matrix[$module->id][$aksi] = $override !== null
                    ? $override[$aksi]
                    : in_array($aksi, $defaults, true);
            }
        }

        return $matrix;
    }

    /**
     * Build the effective default permission matrix for a role across modules.
     *
     * @param  Collection<int, RbacModule>  $modules
     * @return array<int, array<string, bool>>
     */
    public function effectiveRolePermissions(string $role, Collection $modules): array
    {
        $matrix = [];

        foreach ($modules as $module) {
            $defaults = $this->defaultsForRole($role, $module->kode);

            foreach (self::AKSI as $aksi) {
                $matrix[$module->id][$aksi] = in_array($aksi, $defaults, true);
            }
        }

        return $matrix;
    }

    /**
     * Build the system config default permission matrix for a role across modules.
     *
     * @param  Collection<int, RbacModule>  $modules
     * @return array<int, array<string, bool>>
     */
    public function configRolePermissions(string $role, Collection $modules): array
    {
        $matrix = [];

        foreach ($modules as $module) {
            $defaults = $this->configDefaultsForRole($role, $module->kode);

            foreach (self::AKSI as $aksi) {
                $matrix[$module->id][$aksi] = in_array($aksi, $defaults, true);
            }
        }

        return $matrix;
    }

    /**
     * Ensure all modules defined in config/rbac.php exist in rbac_modules.
     */
    public function syncModulesFromConfig(): void
    {
        $configured = config('rbac.modules', []);

        if ($configured === []) {
            return;
        }

        $existingKodes = RbacModule::query()->pluck('kode')->flip()->all();
        $inserted = false;

        foreach ($configured as $module) {
            if (isset($existingKodes[$module['kode']])) {
                continue;
            }

            RbacModule::query()->create([
                'kode' => $module['kode'],
                'nama' => $module['nama'],
                'grup' => $module['grup'] ?? 'Umum',
                'deskripsi' => $module['deskripsi'] ?? null,
                'urutan' => $module['urutan'] ?? 0,
                'is_active' => true,
            ]);

            $inserted = true;
        }

        if ($inserted) {
            $this->modulesByKode = null;
        }
    }

    /**
     * Clear cached overrides for a specific user or all users.
     */
    public function flushUserCache(?int $userId = null): void
    {
        if ($userId === null) {
            $this->userOverrides = [];

            return;
        }

        unset($this->userOverrides[$userId]);
    }

    /**
     * Clear cached overrides for a specific role or all roles.
     */
    public function flushRoleCache(?string $role = null): void
    {
        if ($role === null) {
            $this->roleOverrides = [];

            return;
        }

        unset($this->roleOverrides[$role]);
    }

    /**
     * Clear all in-memory RBAC caches.
     */
    public function flushAllCache(): void
    {
        $this->modulesByKode = null;
        $this->userOverrides = [];
        $this->roleOverrides = [];
    }

    /**
     * Load and cache all RBAC modules indexed by module code.
     *
     * @return array<string, array{id: int, is_active: bool}>
     */
    private function getModulesByKode(): array
    {
        if ($this->modulesByKode !== null) {
            return $this->modulesByKode;
        }

        $map = [];

        foreach (RbacModule::query()->get(['id', 'kode', 'is_active']) as $module) {
            $map[$module->kode] = [
                'id' => (int) $module->id,
                'is_active' => (bool) $module->is_active,
            ];
        }

        return $this->modulesByKode = $map;
    }

    /**
     * Load and cache all permission overrides for a single user.
     *
     * @return array<int, array<string, bool>>
     */
    private function getUserOverrides(int $userId): array
    {
        if (isset($this->userOverrides[$userId])) {
            return $this->userOverrides[$userId];
        }

        $rows = RbacPermission::query()
            ->where('user_id', $userId)
            ->get(['rbac_module_id', 'can_view', 'can_create', 'can_update', 'can_delete']);

        $mapped = [];

        foreach ($rows as $row) {
            $mapped[(int) $row->rbac_module_id] = [
                'view' => (bool) $row->can_view,
                'create' => (bool) $row->can_create,
                'update' => (bool) $row->can_update,
                'delete' => (bool) $row->can_delete,
            ];
        }

        return $this->userOverrides[$userId] = $mapped;
    }

    /**
     * Load and cache all role-level permission overrides for a single role.
     *
     * @return array<int, array<string, bool>>
     */
    private function getRoleOverrides(string $role): array
    {
        if (isset($this->roleOverrides[$role])) {
            return $this->roleOverrides[$role];
        }

        if (! Schema::hasTable('rbac_role_permissions')) {
            return $this->roleOverrides[$role] = [];
        }

        $rows = RbacRolePermission::query()
            ->where('role', $role)
            ->get(['rbac_module_id', 'can_view', 'can_create', 'can_update', 'can_delete']);

        $mapped = [];

        foreach ($rows as $row) {
            $mapped[(int) $row->rbac_module_id] = [
                'view' => (bool) $row->can_view,
                'create' => (bool) $row->can_create,
                'update' => (bool) $row->can_update,
                'delete' => (bool) $row->can_delete,
            ];
        }

        return $this->roleOverrides[$role] = $mapped;
    }
}
