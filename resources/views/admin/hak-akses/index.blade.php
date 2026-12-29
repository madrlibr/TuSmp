<x-app-layout>
    <x-slot name="breadcrumb">Hak Akses RBAC</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Hak Akses RBAC</h1>
                <p class="mt-1 text-sm text-slate-600">Pilih user untuk mengatur izin Lihat, Tambah, Ubah, dan Hapus (CRUD) per modul pada sistem TU SMPN 3 Cipatat.</p>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" /><path d="m9 12 2 2 4-4" /></svg>
                <span>{{ $totalModules }} modul tersedia</span>
            </span>
        </div>
    </x-slot>

    <div class="mb-4 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Default Hak Akses per Role</h2>
                <p class="mt-0.5 text-xs text-slate-600">Atur izin bawaan untuk seluruh pengguna berdasarkan role. Penyesuaian per user di bawah tetap diprioritaskan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($editableRoles as $editableRole)
                    @php
                        $overrideCount = (int) ($roleOverrideCounts[$editableRole] ?? 0);
                    @endphp
                    <a
                        href="{{ route('admin.hak-akses.role.edit', $editableRole) }}"
                        class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <span>Role {{ ucfirst($editableRole) }}</span>
                        @if ($overrideCount > 0)
                            <span class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">{{ $overrideCount }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.hak-akses.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama atau email..."
                        aria-label="Cari nama atau email"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-44">
                    <select
                        name="role"
                        aria-label="Filter role"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Role</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption }}" @selected($selectedRole === $roleOption)>
                                {{ ucfirst($roleOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedRole !== '')
                        <a
                            href="{{ route('admin.hak-akses.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $users->total() }}</span> user
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Nama</th>
                        <th scope="col" class="px-4 py-3">Email</th>
                        <th scope="col" class="px-4 py-3">Role</th>
                        <th scope="col" class="px-4 py-3">Status Hak Akses</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($users as $user)
                        @php
                            $roleBadgeClass = match ($user->role) {
                                'admin' => 'bg-blue-50 text-blue-800 ring-blue-800/20',
                                'guru' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                'tendik' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                default => 'bg-slate-100 text-slate-700 ring-slate-600/20',
                            };
                            $editParams = array_filter([
                                'user' => $user,
                                'search' => $search !== '' ? $search : null,
                                'role' => $selectedRole !== '' ? $selectedRole : null,
                                'page' => $users->currentPage() > 1 ? $users->currentPage() : null,
                            ], fn ($value) => filled($value));
                            $avatarThumbUrl = $user->avatarThumbUrl();
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($users->currentPage() - 1) * $users->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if ($avatarThumbUrl)
                                        <img
                                            src="{{ $avatarThumbUrl }}"
                                            alt="{{ $user->name }}"
                                            width="32"
                                            height="32"
                                            loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}"
                                            decoding="async"
                                            class="size-8 shrink-0 rounded-full object-cover ring-1 ring-slate-200"
                                        />
                                    @else
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-800 text-xs font-semibold text-white">
                                            {{ $user->initials() }}
                                        </span>
                                    @endif
                                    <span class="font-medium text-slate-900">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $roleBadgeClass }}">
                                    {{ $user->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($user->modul_diatur_count > 0)
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                                        {{ $user->modul_diatur_count }} modul diatur
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                        Default role
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <a
                                    href="{{ route('admin.hak-akses.edit', $editParams) }}"
                                    aria-label="Tambah hak akses untuk {{ $user->name }}"
                                    class="inline-flex h-8 items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="5.5" /><path d="m21 2-9.6 9.6" /><path d="m15.5 7.5 3 3L22 7l-3-3" /></svg>
                                    <span>Tambah Hak Akses</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada data user yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($users->hasPages() || $users->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($users->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $users->firstItem() }}</span>–<span class="font-medium text-slate-800">{{ $users->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $users->total() }}</span> user
                    @else
                        0 user
                    @endif
                </p>
                <div>
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
