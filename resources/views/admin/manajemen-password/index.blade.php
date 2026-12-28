<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Password Siswa</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Manajemen Password Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Lihat username dan password siswa, ubah password per siswa, atau atur massal per kelas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
                    <span>{{ $totalSiswa }} siswa</span>
                </span>
                <a
                    href="{{ $aturUrl }}"
                    id="atur-per-kelas-btn"
                    class="inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="5.5" /><path d="m21 2-9.6 9.6" /><path d="m15.5 7.5 3 3L22 7l-3-3" /></svg>
                    <span>Atur per Kelas</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80" x-data="{ tampilPassword: true }">
        <!-- Filter Pencarian -->
        <form method="GET" action="{{ route('admin.manajemen-password.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:flex-wrap sm:items-center sm:p-5">
            <div class="relative flex-1 sm:min-w-56 sm:max-w-xs">
                <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                <input
                    type="search"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Cari nama, NISN, atau username..."
                    aria-label="Cari nama, NISN, atau username"
                    class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
            </div>

            <div class="sm:w-40">
                <select
                    name="tingkat_id"
                    aria-label="Filter tingkat"
                    onchange="this.form.submit()"
                    class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Tingkat</option>
                    @foreach ($tingkats as $tingkatOption)
                        <option value="{{ $tingkatOption->id }}" @selected((string) $filters['tingkat_id'] === (string) $tingkatOption->id)>
                            {{ $tingkatOption->kode_tingkat }} — {{ $tingkatOption->nama_tingkat }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:w-48">
                <select
                    name="kelas_id"
                    aria-label="Filter kelas"
                    onchange="this.form.submit()"
                    class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                >
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $kelasOption)
                        <option value="{{ $kelasOption->id }}" @selected((string) $filters['kelas_id'] === (string) $kelasOption->id)>
                            {{ $kelasOption->nama_kelas }}@if ($kelasOption->tingkat) ({{ $kelasOption->tingkat->kode_tingkat }})@endif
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

                @if ($filters['search'] !== '' || $filters['tingkat_id'] !== '' || $filters['kelas_id'] !== '')
                    <a
                        href="{{ route('admin.manajemen-password.index') }}"
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Ringkasan & Aksi Unduh/Cetak -->
        <div class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                <p class="text-xs text-slate-600 tabular-nums">
                    @if ($students->total() > 0)
                        Menampilkan <span class="font-semibold text-slate-900">{{ $students->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $students->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $students->total() }}</span> siswa
                    @else
                        0 siswa
                    @endif
                </p>
                @if ($students->total() > 0)
                    <button
                        type="button"
                        @click="tampilPassword = !tampilPassword"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" /></svg>
                        <span x-text="tampilPassword ? 'Sembunyikan password' : 'Tampilkan password'">Sembunyikan password</span>
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="hidden text-xs text-slate-500 lg:inline">Sesuai filter aktif:</span>
                <a
                    href="{{ route('admin.manajemen-password.export', array_merge(['format' => 'xlsx'], $filterQuery)) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M5 21h14" /></svg>
                    <span>Unduh Excel</span>
                </a>

                <a
                    href="{{ route('admin.manajemen-password.export', array_merge(['format' => 'pdf'], $filterQuery)) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 text-sm font-medium text-red-700 transition-colors duration-150 hover:bg-red-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /></svg>
                    <span>Unduh PDF</span>
                </a>

                <a
                    href="{{ route('admin.manajemen-password.cetak', $filterQuery) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-800 px-3 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 9V3h12v6" /><rect width="12" height="8" x="6" y="14" /></svg>
                    <span>Cetak Kartu Login</span>
                </a>
            </div>
        </div>

        <!-- Tabel Akun -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Nama Siswa</th>
                        <th scope="col" class="px-4 py-3">NISN</th>
                        <th scope="col" class="px-4 py-3">Kelas</th>
                        <th scope="col" class="px-4 py-3">Username <span class="font-normal text-slate-400">(email login)</span></th>
                        <th scope="col" class="px-4 py-3">Password</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($students as $student)
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-800 text-xs font-semibold text-white">
                                        {{ mb_strtoupper(mb_substr($student->nama ?: '-', 0, 2)) }}
                                    </span>
                                    <span class="font-medium text-slate-900">{{ $student->nama ?: '-' }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $student->nisn ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-slate-800">{{ $student->kelas?->nama_kelas ?? '-' }}</span>
                                    @if ($student->kelas?->tingkat)
                                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                            {{ $student->kelas->tingkat->kode_tingkat }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono text-xs text-slate-600">{{ $student->user?->email ?? '-' }}</span>
                                    @if ($student->user?->email)
                                        <button
                                            type="button"
                                            data-copy="{{ $student->user->email }}"
                                            data-copy-label="Username {{ $student->nama }}"
                                            title="Salin username"
                                            aria-label="Salin username {{ $student->nama }}"
                                            class="inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-slate-400 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2" /><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" /></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($student->login_password !== null && $student->login_password !== '')
                                    <div class="flex items-center gap-1.5">
                                        <code x-show="tampilPassword" class="inline-flex items-center rounded-md bg-slate-50 px-2 py-1 font-mono text-xs font-semibold text-slate-900 ring-1 ring-inset ring-slate-200">{{ $student->login_password }}</code>
                                        <code x-show="!tampilPassword" x-cloak class="inline-flex items-center rounded-md bg-slate-50 px-2 py-1 font-mono text-xs font-semibold tracking-widest text-slate-500 ring-1 ring-inset ring-slate-200">••••••••</code>
                                        <button
                                            type="button"
                                            data-copy="{{ $student->login_password }}"
                                            data-copy-label="Password {{ $student->nama }}"
                                            title="Salin password"
                                            aria-label="Salin password {{ $student->nama }}"
                                            class="inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-slate-400 transition-colors duration-150 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2" /><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" /></svg>
                                        </button>
                                    </div>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20" title="Password belum tercatat, atur ulang melalui halaman Atur per Kelas atau ubah password siswa.">
                                        Perlu diatur
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('admin.manajemen-password.siswa.edit', array_merge(['student' => $student->id], $listQuery)) }}"
                                        title="Ubah password {{ $student->nama }}"
                                        aria-label="Ubah password {{ $student->nama }}"
                                        class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="5.5" /><path d="m21 2-9.6 9.6" /><path d="m15.5 7.5 3 3L22 7l-3-3" /></svg>
                                        <span>Ubah Password</span>
                                    </a>
                                    <a
                                        href="{{ route('admin.manajemen-password.cetak-siswa', array_merge(['student' => $student->id], $listQuery)) }}"
                                        target="_blank"
                                        rel="noopener"
                                        title="Cetak kartu login {{ $student->nama }}"
                                        aria-label="Cetak kartu login {{ $student->nama }}"
                                        class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                    >
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 9V3h12v6" /><rect width="12" height="8" x="6" y="14" /></svg>
                                        <span>Cetak</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada siswa yang cocok.</p>
                                <p class="mt-1 text-xs text-slate-500">Ubah kata kunci pencarian atau filter kelas/tingkat.</p>
                                @if ($filters['search'] !== '' || $filters['tingkat_id'] !== '' || $filters['kelas_id'] !== '')
                                    <a
                                        href="{{ route('admin.manajemen-password.index') }}"
                                        class="mt-3 inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                                    >
                                        Reset Filter
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginasi -->
        @if ($students->hasPages())
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    Halaman <span class="font-medium text-slate-800">{{ $students->currentPage() }}</span> dari <span class="font-medium text-slate-800">{{ $students->lastPage() }}</span>
                </p>
                <div>
                    {{ $students->links() }}
                </div>
            </div>
        @endif
    </div>

    <script>
        (function () {
            function fallbackCopy(text) {
                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();

                let copied = false;
                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                }

                document.body.removeChild(textarea);

                return copied;
            }

            document.addEventListener('click', function (event) {
                const button = event.target.closest('[data-copy]');
                if (!button) {
                    return;
                }

                const text = button.getAttribute('data-copy') || '';
                const label = button.getAttribute('data-copy-label') || 'Teks';
                if (!text) {
                    return;
                }

                const selesai = function () {
                    if (typeof window.showToast === 'function') {
                        window.showToast('success', label + ' berhasil disalin.');
                    }
                };

                const gagal = function () {
                    if (typeof window.showToast === 'function') {
                        window.showToast('error', 'Gagal menyalin ' + label.toLowerCase() + '.');
                    }
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(selesai).catch(function () {
                        if (fallbackCopy(text)) {
                            selesai();
                        } else {
                            gagal();
                        }
                    });
                } else if (fallbackCopy(text)) {
                    selesai();
                } else {
                    gagal();
                }
            });
        })();
    </script>
</x-app-layout>
