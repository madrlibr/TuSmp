<x-app-layout>
    <x-slot name="breadcrumb">Default Role {{ $roleLabel }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Default Hak Akses Role {{ $roleLabel }}</h1>
                <p class="mt-1 text-sm text-slate-600">Atur izin bawaan CRUD per modul untuk seluruh akun ber-role <span class="font-medium text-slate-800">{{ $roleLabel }}</span> ({{ $roleUserCount }} user).</p>
            </div>
            <a
                href="{{ route('admin.hak-akses.index') }}"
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
    @endphp

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <form id="hak-akses-role-form" method="POST" action="{{ route('admin.hak-akses.role.update', $role) }}">
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Matriks Izin Default Role {{ $roleLabel }}</h2>
                    <p class="mt-1 text-sm text-slate-600">Perubahan berlaku untuk semua user role {{ $roleLabel }} yang tidak memiliki penyesuaian khusus per user.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        id="check-all-role-permissions"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Centang Semua
                    </button>
                    <button
                        type="button"
                        id="uncheck-all-role-permissions"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        Kosongkan
                    </button>
                </div>
            </div>

            @foreach ($modules->groupBy('grup') as $grup => $modulGrup)
                <section class="border-b border-slate-200 p-4 last:border-b-0 sm:p-5" aria-labelledby="role-grup-{{ \Illuminate\Support\Str::slug($grup) }}">
                    <div class="mb-2.5 flex items-center justify-between gap-3 px-1">
                        <h2 id="role-grup-{{ \Illuminate\Support\Str::slug($grup) }}" class="text-xs font-semibold uppercase tracking-wider text-slate-500">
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
                                    aria-controls="role-modul-panel-{{ $modul->id }}"
                                    class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl px-3.5 py-3 text-left transition-colors duration-150 hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 sm:px-4"
                                >
                                    <span class="min-w-0">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-slate-900">{{ $modul->nama }}</span>
                                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-500">{{ $modul->kode }}</code>
                                        </span>
                                        @if ($modul->deskripsi)
                                            <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $modul->deskripsi }}</span>
                                        @endif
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
                                        <svg class="size-4 shrink-0 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                                    </span>
                                </button>

                                <div
                                    id="role-modul-panel-{{ $modul->id }}"
                                    x-show="open"
                                    x-cloak
                                    class="border-t border-slate-200 bg-white px-3.5 py-4 sm:px-4"
                                >
                                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                        @foreach ($labelAksi as $aksi => $label)
                                            <label
                                                for="role-izin-{{ $modul->id }}-{{ $aksi }}"
                                                class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 transition-colors duration-150 hover:border-blue-300 hover:bg-white focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-800"
                                            >
                                                <input
                                                    type="checkbox"
                                                    id="role-izin-{{ $modul->id }}-{{ $aksi }}"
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
                    href="{{ route('admin.hak-akses.index') }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    Simpan Default Role
                </button>
            </div>
        </form>
    </div>

    @if ($modulDiatur > 0)
        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-red-200 bg-red-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-red-800">Penyesuaian default role aktif</p>
                <p class="mt-0.5 text-xs text-red-700">Role {{ $roleLabel }} memiliki {{ $modulDiatur }} modul yang berbeda dari bawaan sistem.</p>
            </div>
            <form method="POST" action="{{ route('admin.hak-akses.role.destroy', $role) }}" class="reset-role-form">
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3.5 text-sm font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                >
                    Kembalikan ke Bawaan Sistem
                </button>
            </form>
        </div>
    @endif

    <script>
        (function () {
            const form = document.getElementById('hak-akses-role-form');
            if (!form) {
                return;
            }

            const checkboxes = function () {
                return Array.from(form.querySelectorAll('input[type="checkbox"][name^="permissions["]'));
            };

            document.getElementById('check-all-role-permissions')?.addEventListener('click', function () {
                checkboxes().forEach(function (checkbox) {
                    checkbox.checked = true;
                });
            });

            document.getElementById('uncheck-all-role-permissions')?.addEventListener('click', function () {
                checkboxes().forEach(function (checkbox) {
                    checkbox.checked = false;
                });
            });
        })();
    </script>
</x-app-layout>
