<x-app-layout>
    <x-slot name="breadcrumb">Tahun Ajaran</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kelola Tahun Ajaran</h1>
                <p class="mt-1 text-sm text-slate-600">Tahun ajaran dan semester yang dipakai untuk jadwal serta rekap absensi.</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="flex justify-end">
            <a
                href="{{ route('admin.tahun-ajaran.create') }}"
                class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                <span>Tambah Tahun Ajaran</span>
            </a>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
            <form method="GET" action="{{ route('admin.tahun-ajaran.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1 sm:max-w-xs">
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nama atau semester..."
                            aria-label="Cari nama atau semester"
                            class="block h-11 w-full rounded-lg border-0 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex h-11 cursor-pointer items-center justify-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.tahun-ajaran.index') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Reset</a>
                        @endif
                    </div>
                </div>
                <p class="text-xs text-slate-500 tabular-nums">
                    Total: <span class="font-semibold text-slate-800">{{ $tahunAjarans->total() }}</span> tahun ajaran
                </p>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 pr-4 pl-4 sm:pl-5">Nama</th>
                            <th scope="col" class="px-4 py-3">Semester</th>
                            <th scope="col" class="px-4 py-3">Rentang Tanggal</th>
                            <th scope="col" class="px-4 py-3">Jadwal</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="py-3 pr-4 pl-4 text-right sm:pr-5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($tahunAjarans as $item)
                            <tr class="transition-colors duration-150 hover:bg-blue-50/40">
                                <td class="py-3 pr-4 pl-4 font-medium text-slate-900 sm:pl-5">{{ $item->nama }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ ucfirst($item->semester) }}</td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">
                                    {{ $item->tanggal_mulai->translatedFormat('d F Y') }} s.d. {{ $item->tanggal_selesai->translatedFormat('d F Y') }}
                                </td>
                                <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $item->jadwal_harian_count }} hari</td>
                                <td class="px-4 py-3">
                                    @if ($item->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800 ring-1 ring-inset ring-emerald-800/20">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-300">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 pl-4 text-right sm:pr-5">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a
                                            href="{{ route('admin.tahun-ajaran.edit', $item) }}"
                                            class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 transition-colors duration-150 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                                        >
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.tahun-ajaran.destroy', $item) }}" class="inline delete-tahun-ajaran-form" data-nama="{{ $item->nama }} ({{ ucfirst($item->semester) }})">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex h-11 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 text-xs font-medium text-red-600 transition-colors duration-150 hover:bg-red-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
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
                                    Belum ada tahun ajaran. Gunakan tombol Tambah Tahun Ajaran untuk membuat data pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tahunAjarans->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">
                    {{ $tahunAjarans->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        document.querySelectorAll('.delete-tahun-ajaran-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                const nama = form.getAttribute('data-nama') || 'tahun ajaran ini';

                if (typeof window.Swal === 'function') {
                    window.Swal.fire({
                        title: 'Hapus tahun ajaran?',
                        text: 'Data tahun ajaran ' + nama + ' akan dihapus permanen.',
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
                } else if (window.confirm('Hapus tahun ajaran ' + nama + '?')) {
                    form.submit();
                }
            });
        });
    </script>
</x-app-layout>
