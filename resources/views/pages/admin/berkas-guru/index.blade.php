@extends('layouts.admin')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Master Jenis Berkas Arsip Guru</h1>
            <p class="mt-1 text-sm text-slate-600">Master kategori dokumen arsip kepegawaian guru.</p>
        </div>
        <a href="{{ route('admin.berkas-guru.create') }}" class="inline-flex h-11 items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Tambah Jenis Berkas</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach ([['Total', $totalBerkas], ['Wajib', $totalWajib], ['Opsional', $totalOpsional], ['Aktif', $totalAktif], ['Dokumen', $totalDokumenTerunggah]] as [$label, $nilai])
            <div class="rounded-xl bg-white p-4 shadow-xs ring-1 ring-slate-200/80">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-medium text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:pl-5">Kode</th>
                        <th scope="col" class="px-4 py-3">Nama Berkas</th>
                        <th scope="col" class="px-4 py-3">Kategori</th>
                        <th scope="col" class="px-4 py-3">Wajib</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($berkasGurus as $item)
                        <tr class="hover:bg-blue-50/40">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 sm:pl-5">{{ $item->kode }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_berkas }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $kategoriList[$item->kategori] ?? $item->kategori }}</td>
                            <td class="px-4 py-3">{{ $item->wajib ? 'Wajib' : 'Opsional' }}</td>
                            <td class="px-4 py-3">{{ $item->status ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="px-4 py-3 text-right sm:pr-5">
                                <div class="inline-flex gap-1.5">
                                    <a href="{{ route('admin.berkas-guru.edit', $item) }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-blue-50">Edit</a>
                                    <form method="POST" action="{{ route('admin.berkas-guru.destroy', $item) }}" class="delete-berkas-guru-form" data-nama="{{ $item->nama_berkas }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-red-200 bg-white px-3 text-xs font-medium text-red-600 hover:bg-red-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada jenis berkas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($berkasGurus->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $berkasGurus->links() }}</div>
        @endif
    </div>
</div>

<script>
    document.querySelectorAll('.delete-berkas-guru-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const nama = form.getAttribute('data-nama') || 'jenis berkas ini';

            if (typeof window.Swal === 'function') {
                window.Swal.fire({
                    title: 'Hapus jenis berkas?',
                    text: 'Jenis berkas "' + nama + '" akan dihapus permanen.',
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
            } else if (window.confirm('Hapus jenis berkas "' + nama + '"?')) {
                form.submit();
            }
        });
    });
</script>
@endsection
