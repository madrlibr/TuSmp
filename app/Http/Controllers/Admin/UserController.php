<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Rbac\HakAksesService;
use App\Support\AvatarImageHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a paginated, searchable, and filterable list of users.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'avatar', 'created_at'])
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

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'selectedRole' => $role,
            'roles' => User::ROLES,
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => User::ROLES,
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Password::defaults()],
            'role' => ['required', Rule::in(User::ROLES)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $avatarPath = $request->hasFile('avatar')
            ? $request->file('avatar')->store('avatars', 'public')
            : null;

        if ($avatarPath) {
            AvatarImageHelper::ensureThumbnail($avatarPath);
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'password_plain' => $validated['role'] === User::ROLE_SISWA ? $validated['password'] : null,
            'role' => $validated['role'],
            'avatar' => $avatarPath,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('toast_success', 'User baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(Request $request, User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => User::ROLES,
            'filters' => array_filter($request->only(['search', 'role', 'page']), fn ($value) => filled($value)),
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'password' => ['nullable', Password::defaults()],
            'role' => ['required', Rule::in(User::ROLES)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $oldRole = $user->role;

        if ($request->user()->is($user) && $validated['role'] !== $oldRole) {
            throw ValidationException::withMessages([
                'role' => 'Role akun yang sedang aktif tidak dapat diubah sendiri.',
            ]);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
            $payload['password_plain'] = $validated['role'] === User::ROLE_SISWA ? $validated['password'] : null;
        } elseif ($validated['role'] !== User::ROLE_SISWA) {
            $payload['password_plain'] = null;
        }

        if ($request->hasFile('avatar')) {
            AvatarImageHelper::deleteAvatarWithThumb($user->avatar);

            $payload['avatar'] = $request->file('avatar')->store('avatars', 'public');
            AvatarImageHelper::ensureThumbnail($payload['avatar']);
        } elseif ($request->boolean('remove_avatar') && $user->avatar) {
            AvatarImageHelper::deleteAvatarWithThumb($user->avatar);
            $payload['avatar'] = null;
        }

        $user->update($payload);

        if ($oldRole !== $user->role) {
            $user->rbacPermissions()->delete();
            app(HakAksesService::class)->flushUserCache((int) $user->id);
        }

        return redirect()
            ->route('admin.users.index', array_filter([
                'search' => $request->input('filter_search'),
                'role' => $request->input('filter_role'),
                'page' => $request->input('filter_page'),
            ], fn ($value) => filled($value)))
            ->with('toast_success', 'Data user berhasil diperbarui.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $redirectQuery = array_filter([
            'search' => $request->input('filter_search'),
            'role' => $request->input('filter_role'),
            'page' => $request->input('filter_page'),
        ], fn ($value) => filled($value));

        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('admin.users.index', $redirectQuery)
                ->with('toast_error', 'Akun yang sedang aktif tidak dapat dihapus.');
        }

        AvatarImageHelper::deleteAvatarWithThumb($user->avatar);

        $user->delete();

        return redirect()
            ->route('admin.users.index', $redirectQuery)
            ->with('toast_success', 'User berhasil dihapus.');
    }
}
