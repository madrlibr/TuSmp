<x-app-layout>
    <x-slot name="breadcrumb">Hak Akses RBAC</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Tambah Hak Akses</h1>
                <p class="mt-1 text-sm text-slate-600">Atur izin CRUD per modul untuk <span class="font-medium text-slate-800">{{ $user->name }}</span>.</p>
            </div>
            <a
                href="{{ route('admin.hak-akses.index', $filters) }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                <span>Kembali</span>
            </a>
        </div>
    </x-slot>

    @php
        $pakaiOld = session()->hasOldInput();
        $labelAksi = ['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'];
        $hurufAksi = ['view' => 'R', 'create' => 'C', 'update' => 'U', 'delete' => 'D'];
        $avatarThumbUrl = $user->avatarThumbUrl();
    @endphp

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:flex-row sm:items-center sm:justify-between sm:p-5">
        <div class="flex items-center gap-3">
            @if ($avatarThumbUrl)
                <img
                    src="{{ $avatarThumbUrl }}"
                    alt="{{ $user->name }}"
                    width="40"
                    height="40"
                    decoding="async"
                    class="size-10 shrink-0 rounded-full object-cover ring-1 ring-slate-200"
                />
            @else
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-800 text-sm font-semibold text-white">
                    {{ $user->initials() }}
                </span>
            @endif
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $user->email }} · Role {{ $user->roleLabel() }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20 tabular-nums">
                {{ $modules->count() }} modul
            </span>
            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                {{ $modulDiatur }} penyesuaian khusus
            </span>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <form id="hak-akses-form" method="POST" action="{{ route('admin.hak-akses.update', $user) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
            <input type="hidden" name="filter_role" value="{{ $filters['role'] ?? '' }}">
            <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Daftar Modul &amp; Hak Akses CRUD</h2>
                    <p class="mt-1 text-sm text-slate-600">Klik nama modul untuk membuka pilihan izin, lalu centang <span class="font-medium text-slate-800">Lihat (R)</span>, <span class="font-medium text-slate-800">Tambah (C)</span>, <span class="font-medium text-slate-800">Ubah (U)</span>, dan <span class="font-medium text-slate-800">Hapus (D)</span>.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        id="check-all-permissions"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Centang Semua
                    </button>
                    <button
                        type="button"
                        id="uncheck-all-permissions"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Kosongkan
                    </button>
                </div>
            </div>

            @foreach ($modules->groupBy('grup') as $grup => $modulGrup)
                <section class="border-b border-slate-200 p-4 last:border-b-0 sm:p-5" aria-labelledby="grup-{{ \Illuminate\Support\Str::slug($grup) }}">
                    <div class="mb-2.5 flex items-center justify-between gap-3 px-1">
                        <h2 id="grup-{{ \Illuminate\Support\Str::slug($grup) }}" class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            {{ $grup }}
                        </h2>
                        <span class="text-xs text-slate-500 tabular-nums">{{ $modulGrup->count() }} modul</span>
                    </div>

                    <div class="space-y-2">
                        @foreach ($modulGrup as $modul)
                            @php
                                $nilaiIzin = [];
                                foreach ($labelAksi as $aksi => $label) {
                                    $nilaiIzin[$aksi] = $pakaiOld
                                        ? (bool) old("permissions.{$modul->id}.{$aksi}", false)
                                        : (bool) ($effectivePermissions[$modul->id][$aksi] ?? false);
                                }
                                $jumlahIzin = count(array_filter($nilaiIzin));
                            @endphp
                            <div x-data="{ open: false }" class="rounded-xl border border-slate-200 bg-slate-50/50">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-controls="modul-panel-{{ $modul->id }}"
                                    class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3.5 py-3 text-left transition-colors duration-150 hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 sm:px-4"
                                >
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15" /><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" /><path d="m3.3 7 8.7 5 8.7-5" /><path d="M12 22V12" /></svg>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-semibold text-slate-900">{{ $modul->nama }}</span>
                                                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-500">{{ $modul->kode }}</code>
                                            </span>
                                            @if ($modul->deskripsi)
                                                <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $modul->deskripsi }}</span>
                                            @endif
                                        </span>
                                    </span>

                                    <span class="flex shrink-0 items-center gap-1.5">
                                        @foreach ($hurufAksi as $aksi => $huruf)
                                            <span
                                                class="inline-flex size-5 items-center justify-center rounded text-[10px] font-semibold ring-1 ring-inset {{ $nilaiIzin[$aksi] ? 'bg-blue-800 text-white ring-blue-800' : 'bg-white text-slate-400 ring-slate-200' }}"
                                                title="{{ $labelAksi[$aksi] }}: {{ $nilaiIzin[$aksi] ? 'aktif' : 'tidak aktif' }}"
                                            >
                                                {{ $huruf }}
                                            </span>
                                        @endforeach
                                        <span class="hidden w-8 text-right text-xs text-slate-500 tabular-nums sm:inline">{{ $jumlahIzin }}/4</span>
                                        <svg
                                            class="size-4 shrink-0 text-slate-400 transition-transform duration-200"
                                            :class="{ 'rotate-180': open }"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.75"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path d="m6 9 6 6 6-6" />
                                        </svg>
                                    </span>
                                </button>

                                <div
                                    id="modul-panel-{{ $modul->id }}"
                                    x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    class="border-t border-slate-200 bg-white px-3.5 py-4 sm:px-4"
                                >
                                    @if ($modul->deskripsi)
                                        <p class="mb-3 text-xs text-slate-500">{{ $modul->deskripsi }}</p>
                                    @endif

                                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                        @foreach ($labelAksi as $aksi => $label)
                                            <label
                                                for="izin-{{ $modul->id }}-{{ $aksi }}"
                                                class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 transition-colors duration-150 hover:border-blue-300 hover:bg-white focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800"
                                            >
                                                <input
                                                    type="checkbox"
                                                    id="izin-{{ $modul->id }}-{{ $aksi }}"
                                                    name="permissions[{{ $modul->id }}][{{ $aksi }}]"
                                                    value="1"
                                                    @checked($nilaiIzin[$aksi])
                                                    class="size-4 shrink-0 cursor-pointer rounded border-slate-300 accent-blue-800 focus:ring-2 focus:ring-blue-800"
                                                />
                                                <span class="font-medium">{{ $label }}</span>
                                                <span class="ml-auto rounded bg-white px-1.5 py-0.5 text-[10px] font-semibold uppercase text-slate-400 ring-1 ring-inset ring-slate-200">{{ $hurufAksi[$aksi] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-200 px-4 py-4 sm:px-5">
                <a
                    href="{{ route('admin.hak-akses.index', $filters) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    Simpan Hak Akses
                </button>
            </div>
        </form>
    </div>

    @if ($modulDiatur > 0)
        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-red-200 bg-red-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-red-800">Hak akses khusus aktif</p>
                <p class="mt-0.5 text-xs text-red-700">User ini memiliki {{ $modulDiatur }} modul dengan penyesuaian izin di luar default role.</p>
            </div>
            <form
                method="POST"
                action="{{ route('admin.hak-akses.destroy', $user) }}"
                class="reset-hak-akses-form"
                data-user-name="{{ $user->name }}"
            >
                @csrf
                @method('DELETE')
                <input type="hidden" name="filter_search" value="{{ $filters['search'] ?? '' }}">
                <input type="hidden" name="filter_role" value="{{ $filters['role'] ?? '' }}">
                <input type="hidden" name="filter_page" value="{{ $filters['page'] ?? '' }}">
                <button
                    type="submit"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3.5 text-sm font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                >
                    Kembalikan ke Default Role
                </button>
            </form>
        </div>
    @endif

    <script>
        (function () {
            const form = document.getElementById('hak-akses-form');
            if (!form) {
                return;
            }

            const permissionCheckboxes = function () {
                return Array.from(form.querySelectorAll('input[type="checkbox"][name^="permissions["]'));
            };

            document.getElementById('check-all-permissions')?.addEventListener('click', function () {
                permissionCheckboxes().forEach(function (checkbox) {
                    checkbox.checked = true;
                });
            });

            document.getElementById('uncheck-all-permissions')?.addEventListener('click', function () {
                permissionCheckboxes().forEach(function (checkbox) {
                    checkbox.checked = false;
                });
            });

            document.querySelectorAll('.reset-hak-akses-form').forEach(function (resetForm) {
                resetForm.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const userName = resetForm.getAttribute('data-user-name') || 'user ini';
                    const submitForm = function () {
                        resetForm.submit();
                    };

                    if (typeof window.Swal === 'function') {
                        window.Swal.fire({
                            title: 'Kembalikan ke default role?',
                            text: 'Seluruh penyesuaian hak akses ' + userName + ' akan dihapus dan user kembali memakai izin default role.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, kembalikan',
                            cancelButtonText: 'Batal',
                        }).then(function (result) {
                            if (result.isConfirmed) {
                                submitForm();
                            }
                        });
                    } else if (window.confirm('Kembalikan hak akses ' + userName + ' ke default role?')) {
                        submitForm();
                    }
                });
            });
        })();
    </script>
</x-app-layout>
