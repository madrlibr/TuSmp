<x-app-layout>
    <x-slot name="breadcrumb">Ruangan</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Ruangan</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola ruangan beserta kode QR untuk scan absensi tendik ({{ $totalAllRuangan }} ruangan).</p>
            </div>
            <a
                href="{{ route('admin.ruangan.create') }}"
                class="inline-flex h-10 items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                Tambah Ruangan
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.ruangan.index') }}" class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="ruangan-search" class="mb-1.5 block text-sm font-medium text-slate-800">Cari Ruangan</label>
                <input
                    id="ruangan-search"
                    name="search"
                    type="text"
                    value="{{ $search }}"
                    placeholder="Kode, nama, atau keterangan ruangan..."
                    class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                />
            </div>
            <div>
                <label for="ruangan-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                <select id="ruangan-status" name="status" class="block h-10 rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Semua</option>
                    <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900">Cari</button>
                <a href="{{ route('admin.ruangan.index') }}" class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-xs text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 pr-4 pl-5 text-left font-medium">No</th>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Kode</th>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Nama Ruangan</th>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Keterangan</th>
                            <th scope="col" class="px-4 py-3 text-left font-medium">Status</th>
                            <th scope="col" class="py-3 pr-5 pl-4 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($ruanganList as $ruangan)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pr-4 pl-5 text-slate-500 tabular-nums">{{ ($ruanganList->currentPage() - 1) * $ruanganList->perPage() + $loop->iteration }}</td>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $ruangan->kode_ruangan }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $ruangan->nama_ruangan }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $ruangan->keterangan ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ruangan->status_aktif ? 'bg-emerald-50 text-emerald-800 ring-emerald-800/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">
                                        {{ $ruangan->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 pr-5 pl-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a
                                            href="{{ route('admin.ruangan.qr', $ruangan) }}"
                                            class="inline-flex h-8 items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-800 transition-colors duration-150 hover:bg-blue-100"
                                            title="Lihat dan cetak QR absen tendik"
                                        >
                                            QR
                                        </a>
                                        <a
                                            href="{{ route('admin.ruangan.edit', array_merge(['ruangan' => $ruangan->id], ['search' => $search, 'status' => $selectedStatus, 'page' => $ruanganList->currentPage()])) }}"
                                            class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800"
                                        >
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.ruangan.destroy', $ruangan) }}" class="inline delete-ruangan-form" data-ruangan-name="{{ $ruangan->nama_ruangan }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="filter_search" value="{{ $search }}">
                                            <input type="hidden" name="filter_status" value="{{ $selectedStatus }}">
                                            <input type="hidden" name="filter_page" value="{{ $ruanganList->currentPage() }}">
                                            <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada data ruangan yang sesuai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                <span>Menampilkan {{ $ruanganList->firstItem() ?? 0 }}–{{ $ruanganList->lastItem() ?? 0 }} dari {{ $ruanganList->total() }} ruangan</span>
                {{ $ruanganList->links() }}
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.delete-ruangan-form').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    const pesan = 'Hapus ruangan ' + form.dataset.ruanganName + '? QR yang sudah dicetak tidak akan berlaku lagi.';
                    if (window.Swal) {
                        event.preventDefault();
                        window.Swal.fire({
                            title: 'Hapus Ruangan?',
                            text: pesan,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, Hapus',
                            cancelButtonText: 'Batal',
                        }).then((result) => {
                            if (result.isConfirmed) form.submit();
                        });
                    } else if (! window.confirm(pesan)) {
                        event.preventDefault();
                    }
                });
            });
        });
    </script>
</x-app-layout>
