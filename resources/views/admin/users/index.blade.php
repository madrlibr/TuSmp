<x-app-layout>
    <x-slot name="breadcrumb">Kelola User</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola User</h1>
                <p class="mt-1 text-sm text-slate-600">Daftar seluruh akun Admin, Guru, Tendik, dan Siswa pada sistem TU SMPN 3 Cipatat.</p>
            </div>
            <a
                href="{{ route('admin.users.create') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                <span>Tambah User</span>
            </a>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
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
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedRole !== '')
                        <a
                            href="{{ route('admin.users.index') }}"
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
                        <th scope="col" class="px-4 py-3">Dibuat</th>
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
                            $avatarUrl = $user->avatarUrl();
                            $avatarThumbUrl = $user->avatarThumbUrl();
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($users->currentPage() - 1) * $users->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if ($avatarUrl)
                                        <button
                                            type="button"
                                            class="avatar-preview-trigger group relative flex size-8 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full ring-1 ring-slate-200 transition hover:ring-2 hover:ring-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                            data-avatar-src="{{ $avatarUrl }}"
                                            data-avatar-thumb="{{ $avatarThumbUrl }}"
                                            data-avatar-name="{{ $user->name }}"
                                            data-avatar-role="{{ $user->roleLabel() }}"
                                            data-avatar-email="{{ $user->email }}"
                                            title="Klik untuk preview foto {{ $user->name }}"
                                            aria-label="Preview foto profil {{ $user->name }}"
                                        >
                                            <img
                                                src="{{ $avatarThumbUrl }}"
                                                alt="{{ $user->name }}"
                                                width="32"
                                                height="32"
                                                loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}"
                                                decoding="async"
                                                fetchpriority="{{ $loop->index < 4 ? 'high' : 'low' }}"
                                                class="size-full object-cover transition-transform duration-150 group-hover:scale-105"
                                            />
                                            <span
                                                class="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-900/40 text-white opacity-0 transition-opacity duration-150 group-hover:opacity-100"
                                                aria-hidden="true"
                                            >
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /><path d="M11 8v6" /><path d="M8 11h6" /></svg>
                                            </span>
                                        </button>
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
                            <td class="px-4 py-3 text-slate-500 tabular-nums">
                                {{ $user->created_at?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.users.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Edit
                                    </a>

                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline delete-user-form" data-user-name="{{ $user->name }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="filter_search" value="{{ $search }}">
                                            <input type="hidden" name="filter_role" value="{{ $selectedRole }}">
                                            <input type="hidden" name="filter_page" value="{{ $users->currentPage() }}">
                                            <button
                                                type="submit"
                                                class="inline-flex h-8 cursor-pointer items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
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

    <!-- Modal Preview Foto Profil -->
    <div
        id="index-avatar-preview-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="index-avatar-preview-name"
        class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/70 p-4 backdrop-blur-xs"
    >
        <div id="index-avatar-preview-dialog" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 id="index-avatar-preview-name" class="truncate text-base font-semibold text-slate-900"></h2>
                        <span id="index-avatar-preview-role" class="inline-flex shrink-0 items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20"></span>
                    </div>
                    <p id="index-avatar-preview-email" class="mt-0.5 truncate text-xs text-slate-500"></p>
                </div>
                <button
                    type="button"
                    id="index-avatar-preview-close"
                    aria-label="Tutup preview"
                    class="inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5">
                <div
                    class="relative flex min-h-64 items-center justify-center overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200"
                    style="background-image: linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0;"
                >
                    <img
                        id="index-avatar-preview-img"
                        src=""
                        alt="Preview foto profil"
                        class="max-h-[65vh] w-full object-contain transition-opacity duration-150"
                    />
                    <div
                        id="index-avatar-preview-loading"
                        class="pointer-events-none absolute inset-0 hidden items-center justify-center bg-white/50 backdrop-blur-[1px]"
                    >
                        <div class="size-7 animate-spin rounded-full border-2 border-blue-800 border-t-transparent"></div>
                    </div>
                    <p id="index-avatar-preview-error" class="hidden px-4 text-center text-xs text-red-600">
                        Gagal memuat foto profil.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end border-t border-slate-200 bg-slate-50 px-5 py-3">
                <button
                    type="button"
                    id="index-avatar-preview-dismiss"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('index-avatar-preview-modal');
            const dialog = document.getElementById('index-avatar-preview-dialog');
            const previewImg = document.getElementById('index-avatar-preview-img');
            const nameEl = document.getElementById('index-avatar-preview-name');
            const roleEl = document.getElementById('index-avatar-preview-role');
            const emailEl = document.getElementById('index-avatar-preview-email');
            const loadingEl = document.getElementById('index-avatar-preview-loading');
            const errorEl = document.getElementById('index-avatar-preview-error');
            const closeBtn = document.getElementById('index-avatar-preview-close');
            const dismissBtn = document.getElementById('index-avatar-preview-dismiss');

            const prefetchedUrls = new Set();
            let activeRequestId = 0;

            function prefetchFullImage(url) {
                if (!url || prefetchedUrls.has(url)) {
                    return;
                }
                prefetchedUrls.add(url);
                const img = new Image();
                img.decoding = 'async';
                img.src = url;
            }

            function openAvatarPreview(trigger) {
                if (!modal || !previewImg) {
                    return;
                }

                const fullSrc = trigger.getAttribute('data-avatar-src') || '';
                const thumbSrc = trigger.getAttribute('data-avatar-thumb') || '';
                const userName = trigger.getAttribute('data-avatar-name') || 'Foto Profil';
                const userRole = trigger.getAttribute('data-avatar-role') || '';
                const userEmail = trigger.getAttribute('data-avatar-email') || '';

                if (!fullSrc) {
                    return;
                }

                activeRequestId += 1;
                const currentRequest = activeRequestId;

                if (nameEl) {
                    nameEl.textContent = userName;
                }
                if (roleEl) {
                    roleEl.textContent = userRole;
                    roleEl.classList.toggle('hidden', !userRole);
                }
                if (emailEl) {
                    emailEl.textContent = userEmail;
                }

                errorEl?.classList.add('hidden');
                previewImg.classList.remove('hidden');
                previewImg.alt = 'Foto profil ' + userName;

                if (thumbSrc && thumbSrc !== fullSrc) {
                    previewImg.src = thumbSrc;
                    loadingEl?.classList.remove('hidden');
                    loadingEl?.classList.add('flex');

                    const hiRes = new Image();
                    hiRes.decoding = 'async';
                    hiRes.onload = function () {
                        if (currentRequest !== activeRequestId) {
                            return;
                        }
                        previewImg.src = fullSrc;
                        loadingEl?.classList.add('hidden');
                        loadingEl?.classList.remove('flex');
                    };
                    hiRes.onerror = function () {
                        if (currentRequest !== activeRequestId) {
                            return;
                        }
                        loadingEl?.classList.add('hidden');
                        loadingEl?.classList.remove('flex');
                    };
                    hiRes.src = fullSrc;
                } else {
                    loadingEl?.classList.add('hidden');
                    loadingEl?.classList.remove('flex');
                    previewImg.src = fullSrc;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }

            function closeAvatarPreview() {
                if (!modal) {
                    return;
                }
                activeRequestId += 1;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }

            previewImg?.addEventListener('error', function () {
                loadingEl?.classList.add('hidden');
                loadingEl?.classList.remove('flex');
                previewImg.classList.add('hidden');
                errorEl?.classList.remove('hidden');
            });

            document.querySelectorAll('.avatar-preview-trigger').forEach(function (trigger) {
                const warm = function () {
                    prefetchFullImage(trigger.getAttribute('data-avatar-src'));
                };
                trigger.addEventListener('mouseenter', warm, { once: true });
                trigger.addEventListener('focus', warm, { once: true });
                trigger.addEventListener('click', function () {
                    openAvatarPreview(trigger);
                });
            });

            closeBtn?.addEventListener('click', closeAvatarPreview);
            dismissBtn?.addEventListener('click', closeAvatarPreview);

            modal?.addEventListener('click', function (event) {
                if (dialog && !dialog.contains(event.target)) {
                    closeAvatarPreview();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeAvatarPreview();
                }
            });
        })();

        document.querySelectorAll('.delete-user-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const userName = form.getAttribute('data-user-name') || 'user ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus user?',
                        text: 'Akun ' + userName + ' akan dihapus permanen.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus akun user ' + userName + '?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>

