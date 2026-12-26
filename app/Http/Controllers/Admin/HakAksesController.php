<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RbacModule;
use App\Models\RbacPermission;
use App\Models\User;
use App\Services\Rbac\HakAksesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HakAksesController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of users for RBAC management.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'avatar', 'created_at'])
            ->withCount('rbacPermissions as modul_diatur_count')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($role, User::ROLES, true), function ($query) use ($role) {
                $query->where('role', $role);
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.hak-akses.index', [
            'users' => $users,
            'search' => $search,
            'selectedRole' => $role,
            'roles' => User::ROLES,
            'totalModules' => RbacModule::query()->aktif()->count(),
        ]);
    }

    /**
     * Show the module list with CRUD permission checkboxes for a user.
     */
    public function edit(Request $request, User $user, HakAksesService $hakAkses): View
    {
        $modules = RbacModule::query()->aktif()->terurut()->get();

        return view('admin.hak-akses.edit', [
            'user' => $user,
            'modules' => $modules,
            'effectivePermissions' => $hakAkses->effectivePermissions($user, $modules),
            'modulDiatur' => RbacPermission::query()->where('user_id', $user->id)->count(),
            'filters' => array_filter(
                $request->only(['search', 'role', 'page']),
                fn ($value) => filled($value)
            ),
        ]);
    }

    /**
     * Store the submitted CRUD permission matrix for a user.
     */
    public function update(Request $request, User $user, HakAksesService $hakAkses): RedirectResponse
    {
        $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['nullable', 'boolean'],
        ], [
            'permissions.array' => 'Format hak akses tidak valid.',
            'permissions.*.array' => 'Format hak akses modul tidak valid.',
            'permissions.*.*.boolean' => 'Nilai izin hak akses tidak valid.',
        ]);

        $modules = RbacModule::query()->aktif()->terurut()->get();
        $matrix = [];

        foreach ($modules as $module) {
            foreach (HakAksesService::AKSI as $aksi) {
                $matrix[$module->id][$aksi] = $request->boolean("permissions.{$module->id}.{$aksi}");
            }
        }

        if ($request->user()->is($user)) {
            $hakAksesModule = $modules->firstWhere('kode', 'hak_akses');

            if ($hakAksesModule
                && (! $matrix[$hakAksesModule->id]['view'] || ! $matrix[$hakAksesModule->id]['update'])) {
                throw ValidationException::withMessages([
                    'permissions' => 'Izin Lihat dan Ubah pada modul Hak Akses RBAC untuk akun sendiri tidak dapat dihapus agar akses pengelolaan tidak terkunci.',
                ]);
            }
        }

        $existing = RbacPermission::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('rbac_module_id');

        DB::transaction(function () use ($modules, $matrix, $existing, $user, $hakAkses) {
            foreach ($modules as $module) {
                $submitted = $matrix[$module->id];
                $defaults = [];

                foreach (HakAksesService::AKSI as $aksi) {
                    $defaults[$aksi] = in_array(
                        $aksi,
                        $hakAkses->defaultsForRole($user->role, $module->kode),
                        true
                    );
                }

                if ($submitted === $defaults) {
                    if ($existing->has($module->id)) {
                        RbacPermission::query()
                            ->where('user_id', $user->id)
                            ->where('rbac_module_id', $module->id)
                            ->delete();
                    }

                    continue;
                }

                RbacPermission::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'rbac_module_id' => $module->id,
                    ],
                    [
                        'can_view' => $submitted['view'],
                        'can_create' => $submitted['create'],
                        'can_update' => $submitted['update'],
                        'can_delete' => $submitted['delete'],
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.hak-akses.index', $this->redirectFilters($request))
            ->with('toast_success', 'Hak akses untuk '.$user->name.' berhasil diperbarui.');
    }

    /**
     * Remove all permission overrides for a user so role defaults apply again.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $deleted = RbacPermission::query()->where('user_id', $user->id)->delete();

        if ($deleted === 0) {
            return redirect()
                ->route('admin.hak-akses.index', $this->redirectFilters($request))
                ->with('toast_error', 'Tidak ada hak akses khusus yang perlu dikembalikan untuk '.$user->name.'.');
        }

        return redirect()
            ->route('admin.hak-akses.index', $this->redirectFilters($request))
            ->with('toast_success', 'Hak akses khusus '.$user->name.' berhasil dihapus dan kembali mengikuti default role.');
    }

    /**
     * Extract non-empty index query filters submitted with forms.
     *
     * @return array<string, mixed>
     */
    private function redirectFilters(Request $request): array
    {
        return array_filter([
            'search' => $request->input('filter_search'),
            'role' => $request->input('filter_role'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));
    }
}
