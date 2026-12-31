<x-app-layout>
    <x-slot name="breadcrumb">Guru Pengajar</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Guru Pengajar</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola kode guru, nama guru, kode mapel, dan mata pelajaran yang diampu.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.guru-pengajar.create') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    <span>Tambah Guru Pengajar</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search & Filter Toolbar -->
        <form method="GET" action="{{ route('admin.guru-pengajar.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="relative flex-1 sm:min-w-56 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kode guru, nama, atau mapel..."
                        aria-label="Cari kode guru, nama, atau mapel"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="sm:w-48">
                    <select
                        name="guru_id"
                        aria-label="Filter nama guru"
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

                <div class="sm:w-52">
                    <select
                        name="mata_pelajaran_id"
                        aria-label="Filter mata pelajaran"
                        onchange="this.form.submit()"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    >
                        <option value="">Semua Mata Pelajaran</option>
                        @foreach ($mataPelajaranList as $mapelOption)
                            <option value="{{ $mapelOption->id }}" @selected((string) $selectedMapelId === (string) $mapelOption->id)>
                                {{ $mapelOption->kode_pelajaran }} - {{ $mapelOption->nama_mata_pelajaran }}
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

                    @if ($search !== '' || $selectedGuruId !== '' || $selectedMapelId !== '')
                        <a
                            href="{{ route('admin.guru-pengajar.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <div class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ number_format($totalAll) }}</span> data
            </div>
        </form>

        <!-- Data Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium uppercase tracking-wider text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3">Kode Guru</th>
                        <th scope="col" class="px-4 py-3">Nama Guru</th>
                        <th scope="col" class="px-4 py-3">Kode Mapel</th>
                        <th scope="col" class="px-4 py-3">Nama Mata Pelajaran</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70">
                    @forelse ($guruPengajarList as $item)
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-800 ring-1 ring-inset ring-blue-800/20 tabular-nums">
                                    {{ $item->kode_guru }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $item->guru?->nama_gelar ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-medium text-slate-700">
                                {{ $item->mataPelajaran?->kode_pelajaran ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $item->mataPelajaran?->nama_mata_pelajaran ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.guru-pengajar.edit', array_merge(['guruPengajar' => $item], $filterQuery)) }}"
                                        class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50"
                                    >
                                        Edit
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.guru-pengajar.destroy', $item) }}"
                                        class="inline"
                                        onsubmit="return window.confirmHapusGuruPengajar ? window.confirmHapusGuruPengajar(event, @js($item->kode_guru.' - '.($item->guru?->nama_gelar ?? ''))) : confirm('Hapus data guru pengajar ini?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_guru_id" value="{{ $selectedGuruId }}">
                                        <input type="hidden" name="filter_mata_pelajaran_id" value="{{ $selectedMapelId }}">
                                        <input type="hidden" name="filter_page" value="{{ $guruPengajarList->currentPage() }}">
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-red-200 bg-red-50 px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-100"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada data guru pengajar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-600 tabular-nums">
                @if ($guruPengajarList->total() > 0)
                    Menampilkan {{ $guruPengajarList->firstItem() }}–{{ $guruPengajarList->lastItem() }} dari {{ $guruPengajarList->total() }}
                @else
                    Menampilkan 0 data
                @endif
            </p>
            {{ $guruPengajarList->links() }}
        </div>
    </div>

    <script>
        window.confirmHapusGuruPengajar = function (event, label) {
            event.preventDefault();
            const form = event.target;
            if (typeof window.Swal === 'function') {
                window.Swal.fire({
                    title: 'Hapus Guru Pengajar?',
                    text: `Data "${label}" akan dihapus permanen.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
                return false;
            }
            if (confirm(`Hapus data "${label}"?`)) {
                form.submit();
            }
            return false;
        };
    </script>
</x-app-layout>
