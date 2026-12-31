<x-app-layout>
    <x-slot name="breadcrumb">Wali Kelas</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Wali Kelas</h1>
                <p class="mt-1 text-sm text-slate-600">Daftar penugasan guru sebagai wali kelas beserta NIP dan tahun ajarannya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.wali-kelas.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Wali Kelas</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.wali-kelas.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama guru, NIP, atau kelas..."
                        aria-label="Cari nama guru, NIP, atau kelas"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-48">
                    <select
                        name="tahun_ajaran_id"
                        aria-label="Filter tahun ajaran"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach ($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}" @selected((string) $selectedTahunAjaranId === (string) $ta->id)>
                                {{ $ta->nama }}{{ $ta->semester ? ' — '.ucfirst($ta->semester) : '' }}{{ $ta->is_active ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:w-40">
                    <select
                        name="status"
                        aria-label="Filter status"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Status</option>
                        <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '' || $selectedStatus !== '' || $selectedTahunAjaranId !== '')
                        <a
                            href="{{ route('admin.wali-kelas.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $waliKelasList->total() }}</span> data
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Guru / Wali Kelas</th>
                        <th scope="col" class="px-4 py-3">NIP</th>
                        <th scope="col" class="px-4 py-3">Kelas</th>
                        <th scope="col" class="px-4 py-3">Tahun Ajaran</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($waliKelasList as $waliKelas)
                        @php
                            $editParams = array_filter([
                                'waliKelas' => $waliKelas,
                                'search' => $search !== '' ? $search : null,
                                'status' => $selectedStatus !== '' ? $selectedStatus : null,
                                'tahun_ajaran_id' => $selectedTahunAjaranId !== '' ? $selectedTahunAjaranId : null,
                                'page' => $waliKelasList->currentPage() > 1 ? $waliKelasList->currentPage() : null,
                            ], fn ($value) => filled($value));
                            $nipDisplay = $waliKelas->guru?->nip ?: ($waliKelas->guru?->nip_yayasan ?: '-');
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($waliKelasList->currentPage() - 1) * $waliKelasList->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $waliKelas->guru?->nama_gelar ?? '-' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-700 tabular-nums">
                                {{ $nipDisplay }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-900">{{ $waliKelas->kelas?->nama_kelas ?? '-' }}</span>
                                @if ($waliKelas->kelas?->tingkat)
                                    <span
                                        title="{{ $waliKelas->kelas->tingkat->nama_tingkat }}"
                                        class="ml-1.5 inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20"
                                    >
                                        {{ $waliKelas->kelas->tingkat->kode_tingkat }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                @if ($waliKelas->tahunAjaran)
                                    {{ $waliKelas->tahunAjaran->nama }}
                                    @if ($waliKelas->tahunAjaran->semester)
                                        <span class="text-xs text-slate-500">({{ ucfirst($waliKelas->tahunAjaran->semester) }})</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($waliKelas->status === \App\Models\WaliKelas::STATUS_AKTIF)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.wali-kelas.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.wali-kelas.destroy', $waliKelas) }}"
                                        class="inline delete-wali-kelas-form"
                                        data-label="{{ ($waliKelas->guru?->nama_lengkap ?? 'Guru').' — '.($waliKelas->kelas?->nama_kelas ?? 'Kelas') }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_status" value="{{ $selectedStatus }}">
                                        <input type="hidden" name="filter_tahun_ajaran_id" value="{{ $selectedTahunAjaranId }}">
                                        <input type="hidden" name="filter_page" value="{{ $waliKelasList->currentPage() }}">
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada data wali kelas yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between">
            <p class="tabular-nums">
                @if ($waliKelasList->total() > 0)
                    Menampilkan <span class="font-medium text-slate-900">{{ $waliKelasList->firstItem() }}</span>–<span class="font-medium text-slate-900">{{ $waliKelasList->lastItem() }}</span> dari <span class="font-medium text-slate-900">{{ $waliKelasList->total() }}</span> data
                @else
                    Menampilkan 0 data
                @endif
            </p>
            <div>
                {{ $waliKelasList->links() }}
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('.delete-wali-kelas-form').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    const label = form.getAttribute('data-label') || 'data wali kelas ini';

                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            title: 'Hapus wali kelas?',
                            text: 'Data "' + label + '" akan dihapus permanen.',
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
                        return;
                    }

                    if (window.confirm('Hapus data wali kelas "' + label + '"?')) {
                        form.submit();
                    }
                });
            });
        })();
    </script>
</x-app-layout>
