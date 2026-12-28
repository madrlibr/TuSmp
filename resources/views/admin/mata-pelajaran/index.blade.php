<x-app-layout>
    <x-slot name="breadcrumb">Mata Pelajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Mata Pelajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola kode pelajaran, nama mata pelajaran, guru pengajar, dan statusnya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.mata-pelajaran.export', $filterQuery) }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3" /><path d="m7 10 5 5 5-5" /><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /></svg>
                    <span>Export</span>
                </a>
                <a
                    href="{{ route('admin.mata-pelajaran.import') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M5 21h14a2 2 0 0 0 2-2v-4" /><path d="M3 15v4a2 2 0 0 0 2 2" /></svg>
                    <span>Import</span>
                </a>
                <a
                    href="{{ route('admin.mata-pelajaran.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Mata Pelajaran</span>
                </a>
            </div>
        </div>
    </x-slot>

    @if (session('import_errors'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc space-y-1">
                @foreach ((array) session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $sortLink = function (string $column) use ($filterQuery, $sort, $direction): string {
            $nextDirection = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
            return route('admin.mata-pelajaran.index', array_merge($filterQuery, ['sort' => $column, 'direction' => $nextDirection]));
        };
        $sortIndicator = function (string $column) use ($sort, $direction): string {
            if ($sort !== $column) {
                return '';
            }
            return $direction === 'asc' ? '▲' : '▼';
        };
    @endphp

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.mata-pelajaran.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 sm:min-w-56 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kode, nama, atau guru..."
                        aria-label="Cari kode, nama, atau guru"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-48">
                    <select
                        name="guru_id"
                        aria-label="Filter guru pengajar"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Guru</option>
                        @foreach ($gurus as $guruOption)
                            <option value="{{ $guruOption->id }}" @selected((string) $selectedGuruId === (string) $guruOption->id)>
                                {{ $guruOption->nama_gelar }}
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
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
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

                    @if ($search !== '' || $selectedGuruId !== '' || $selectedStatus !== '' || $sort !== 'kode_pelajaran' || $direction !== 'asc')
                        <a
                            href="{{ route('admin.mata-pelajaran.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $mataPelajaranList->total() }}</span> dari {{ $totalAll }} mata pelajaran
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">
                            <a href="{{ $sortLink('kode_pelajaran') }}" class="inline-flex items-center gap-1 hover:text-blue-800">
                                Kode Pelajaran <span aria-hidden="true">{{ $sortIndicator('kode_pelajaran') }}</span>
                            </a>
                        </th>
                        <th scope="col" class="px-4 py-3">
                            <a href="{{ $sortLink('nama_mata_pelajaran') }}" class="inline-flex items-center gap-1 hover:text-blue-800">
                                Nama Mata Pelajaran <span aria-hidden="true">{{ $sortIndicator('nama_mata_pelajaran') }}</span>
                            </a>
                        </th>
                        <th scope="col" class="px-4 py-3">Guru Pengajar</th>
                        <th scope="col" class="px-4 py-3">
                            <a href="{{ $sortLink('status') }}" class="inline-flex items-center gap-1 hover:text-blue-800">
                                Status <span aria-hidden="true">{{ $sortIndicator('status') }}</span>
                            </a>
                        </th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($mataPelajaranList as $mataPelajaran)
                        @php
                            $editParams = array_filter([
                                'mataPelajaran' => $mataPelajaran,
                                'search' => $search !== '' ? $search : null,
                                'status' => $selectedStatus !== '' ? $selectedStatus : null,
                                'guru_id' => $selectedGuruId !== '' ? $selectedGuruId : null,
                                'sort' => $sort !== 'kode_pelajaran' ? $sort : null,
                                'direction' => $direction !== 'asc' ? $direction : null,
                                'page' => $mataPelajaranList->currentPage() > 1 ? $mataPelajaranList->currentPage() : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($mataPelajaranList->currentPage() - 1) * $mataPelajaranList->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                    {{ $mataPelajaran->kode_pelajaran }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $mataPelajaran->nama_mata_pelajaran }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                @if ($mataPelajaran->guru)
                                    <span class="font-medium text-slate-800">{{ $mataPelajaran->guru->nama_gelar }}</span>
                                    @if ($mataPelajaran->guru->nip)
                                        <span class="block text-xs text-slate-500">NIP: {{ $mataPelajaran->guru->nip }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">Belum diatur</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($mataPelajaran->status === \App\Models\MataPelajaran::STATUS_AKTIF)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        {{ $mataPelajaran->statusLabel() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                        {{ $mataPelajaran->statusLabel() }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.mata-pelajaran.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.mata-pelajaran.destroy', $mataPelajaran) }}" class="inline delete-mata-pelajaran-form" data-nama="{{ $mataPelajaran->nama_mata_pelajaran }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_status" value="{{ $selectedStatus }}">
                                        <input type="hidden" name="filter_guru_id" value="{{ $selectedGuruId }}">
                                        <input type="hidden" name="filter_sort" value="{{ $sort }}">
                                        <input type="hidden" name="filter_direction" value="{{ $direction }}">
                                        <input type="hidden" name="filter_page" value="{{ $mataPelajaranList->currentPage() }}">
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada data mata pelajaran yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($mataPelajaranList->hasPages() || $mataPelajaranList->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($mataPelajaranList->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $mataPelajaranList->firstItem() }}</span>-<span class="font-medium text-slate-800">{{ $mataPelajaranList->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $mataPelajaranList->total() }}</span> mata pelajaran
                    @else
                        0 mata pelajaran
                    @endif
                </p>
                <div>
                    {{ $mataPelajaranList->links() }}
                </div>
            </div>
        @endif
    </div>

    <script>
        document.querySelectorAll('.delete-mata-pelajaran-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const nama = form.getAttribute('data-nama') || 'mata pelajaran ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus mata pelajaran?',
                        text: 'Mata pelajaran ' + nama + ' akan dihapus permanen. Jadwal pelajaran yang memakai mata pelajaran ini juga ikut terhapus.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal',
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else if (window.confirm('Hapus mata pelajaran ' + nama + '?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
