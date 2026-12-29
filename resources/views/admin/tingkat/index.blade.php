<x-app-layout>
    <x-slot name="breadcrumb">Tingkat</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Tingkat</h1>
                <p class="mt-1 text-sm text-slate-600">Daftar tingkat kelas dan jumlah rombongan belajar pada sistem TU SMPN 3 Cipatat.</p>
            </div>
            <a
                href="{{ route('admin.tingkat.create') }}"
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                <span>Tambah Tingkat</span>
            </a>
        </div>
    </x-slot>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <!-- Search Toolbar -->
        <form method="GET" action="{{ route('admin.tingkat.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1 sm:max-w-xs">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34" /><circle cx="11" cy="11" r="8" /></svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama atau kode tingkat..."
                        aria-label="Cari nama atau kode tingkat"
                        class="block h-9 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-3.5 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900"
                    >
                        Cari
                    </button>

                    @if ($search !== '')
                        <a
                            href="{{ route('admin.tingkat.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-600 transition-colors duration-150 hover:bg-slate-50 hover:text-slate-900"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <p class="text-xs text-slate-500 tabular-nums">
                Total: <span class="font-semibold text-slate-800">{{ $tingkats->total() }}</span> tingkat
            </p>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">#</th>
                        <th scope="col" class="px-4 py-3">Nama Tingkat</th>
                        <th scope="col" class="px-4 py-3">Kode Tingkat</th>
                        <th scope="col" class="px-4 py-3">Jumlah Rombel</th>
                        <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($tingkats as $tingkat)
                        @php
                            $editParams = array_filter([
                                'tingkat' => $tingkat,
                                'search' => $search !== '' ? $search : null,
                                'page' => $tingkats->currentPage() > 1 ? $tingkats->currentPage() : null,
                            ], fn ($value) => filled($value));
                        @endphp
                        <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                            <td class="py-3 pr-4 pl-4 text-slate-500 tabular-nums sm:pl-5">
                                {{ ($tingkats->currentPage() - 1) * $tingkats->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $tingkat->nama_tingkat }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-800 ring-1 ring-inset ring-blue-800/20">
                                    {{ $tingkat->kode_tingkat }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 tabular-nums">
                                <span class="font-medium text-slate-900">{{ $tingkat->kelas_count }}</span> rombel
                            </td>
                            <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.tingkat.edit', $editParams) }}"
                                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.tingkat.destroy', $tingkat) }}" class="inline delete-tingkat-form" data-tingkat-name="{{ $tingkat->nama_tingkat }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="filter_search" value="{{ $search }}">
                                        <input type="hidden" name="filter_page" value="{{ $tingkats->currentPage() }}">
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
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada data tingkat yang sesuai dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($tingkats->hasPages() || $tingkats->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500 tabular-nums">
                    @if ($tingkats->total() > 0)
                        Menampilkan <span class="font-medium text-slate-800">{{ $tingkats->firstItem() }}</span>–<span class="font-medium text-slate-800">{{ $tingkats->lastItem() }}</span> dari <span class="font-medium text-slate-800">{{ $tingkats->total() }}</span> tingkat
                    @else
                        0 tingkat
                    @endif
                </p>
                <div>
                    {{ $tingkats->links() }}
                </div>
            </div>
        @endif
    </div>

    <script>
        document.querySelectorAll('.delete-tingkat-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const tingkatName = form.getAttribute('data-tingkat-name') || 'tingkat ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus tingkat?',
                        text: 'Data ' + tingkatName + ' akan dihapus permanen.',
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
                } else if (window.confirm('Hapus tingkat ' + tingkatName + '?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
