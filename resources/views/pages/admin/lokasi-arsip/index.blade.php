@extends('layouts.admin')

@section('content')
<div class="space-y-5" x-data="{
    deleteModal: false,
    deleteUrl: '',
    deleteName: '',
    openDelete(url, name) {
        this.deleteUrl = url;
        this.deleteName = name;
        this.deleteModal = true;
    }
}">
    {{-- Header & Breadcrumb --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <a href="{{ route('admin.guru.index') }}" class="hover:text-blue-600 transition font-medium">Guru & Tenaga Didik</a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <span class="font-bold text-slate-800">Master Lokasi Arsip</span>
            </nav>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">
                    Master Lokasi Penyimpanan Arsip
                </h1>
                <span class="text-xs font-medium text-slate-400">({{ $totalLokasi }} Lokasi)</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Pengelolaan fisik lemari, rak, bantex, dan box file penyimpanan dokumen di sekolah.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.lokasi-arsip.export', request()->query()) }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-file-excel text-emerald-600 text-xs"></i>
                <span>Ekspor CSV</span>
            </a>
            <a
                href="{{ route('admin.lokasi-arsip.create') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Tambah Lokasi Arsip</span>
            </a>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 text-xs font-medium flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Total Lokasi</span>
                    <span class="text-xl font-extrabold text-slate-900">{{ $totalLokasi }}</span>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-md bg-blue-50 text-blue-700">
                    <i class="fa-solid fa-warehouse text-sm"></i>
                </div>
            </div>
            <span class="text-[11px] text-slate-500 mt-1 block">{{ $lokasiAktif }} aktif digunakan</span>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Lemari Arsip</span>
                    <span class="text-xl font-extrabold text-slate-900">{{ $totalLemari }}</span>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-md bg-indigo-50 text-indigo-700">
                    <i class="fa-solid fa-door-closed text-sm"></i>
                </div>
            </div>
            <span class="text-[11px] text-slate-500 mt-1 block">Unit lemari tertutup</span>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Rak & Box File</span>
                    <span class="text-xl font-extrabold text-slate-900">{{ $totalRak + $totalBantexBox }}</span>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-md bg-amber-50 text-amber-700">
                    <i class="fa-solid fa-boxes-stacked text-sm"></i>
                </div>
            </div>
            <span class="text-[11px] text-slate-500 mt-1 block">{{ $totalRak }} rak, {{ $totalBantexBox }} box/bantex</span>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Berkas Terdata</span>
                    <span class="text-xl font-extrabold text-slate-900">{{ $totalBerkasTersimpan }}</span>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-md bg-emerald-50 text-emerald-700">
                    <i class="fa-solid fa-folder-open text-sm"></i>
                </div>
            </div>
            <span class="text-[11px] text-slate-500 mt-1 block">Tersimpan di fisik</span>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
        <form method="GET" action="{{ route('admin.lokasi-arsip.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
            {{-- Pencarian --}}
            <div class="relative sm:col-span-4">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 pointer-events-none">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari kode lokasi, nama, ruangan..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400"
                >
            </div>

            {{-- Filter Tipe --}}
            <div class="sm:col-span-2">
                <select
                    name="tipe_penyimpanan"
                    class="w-full py-2 px-2.5 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Tipe</option>
                    @foreach($tipeList as $t)
                        <option value="{{ $t }}" {{ request('tipe_penyimpanan') === $t ? 'selected' : '' }}>
                            {{ $t }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Kategori --}}
            <div class="sm:col-span-2">
                <select
                    name="kategori"
                    class="w-full py-2 px-2.5 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $k)
                        <option value="{{ $k }}" {{ request('kategori') === $k ? 'selected' : '' }}>
                            {{ $k }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Ruangan --}}
            <div class="sm:col-span-2">
                <select
                    name="gedung_ruang"
                    class="w-full py-2 px-2.5 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Ruangan</option>
                    @foreach($gedungList as $g)
                        <option value="{{ $g }}" {{ request('gedung_ruang') === $g ? 'selected' : '' }}>
                            {{ $g }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Tombol Aksi --}}
            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button
                    type="submit"
                    class="flex-1 py-2 px-3 text-xs font-semibold rounded-md bg-slate-900 text-white hover:bg-slate-800 transition text-center"
                >
                    Filter
                </button>
                @if(request()->anyFilled(['search', 'tipe_penyimpanan', 'kategori', 'gedung_ruang', 'status']))
                    <a
                        href="{{ route('admin.lokasi-arsip.index') }}"
                        class="py-2 px-2.5 text-xs font-medium rounded-md border border-slate-300 text-slate-600 hover:bg-slate-50 transition"
                        title="Reset Filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Data Lokasi Arsip --}}
    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-12 text-center">No</th>
                        <th class="py-3 px-4 w-36">Kode Lokasi</th>
                        <th class="py-3 px-4">Nama Lokasi & Posisi</th>
                        <th class="py-3 px-3">Gedung / Ruangan</th>
                        <th class="py-3 px-3">Tipe & Kategori</th>
                        <th class="py-3 px-4">Kapasitas & Keterisian</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($lokasiArsips as $index => $item)
                        @php
                            $totalBerkas = $item->total_berkas;
                            $kapasitas = $item->kapasitas;
                            $pct = $item->persentase_kapasitas;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-3 text-center font-bold text-slate-800">
                                {{ $lokasiArsips->firstItem() + $index }}
                            </td>

                            {{-- Kode Lokasi --}}
                            <td class="py-3 px-4">
                                <a href="{{ route('admin.lokasi-arsip.show', $item) }}" class="inline-flex items-center gap-1.5 font-mono font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200 hover:bg-blue-100 transition">
                                    <i class="fa-solid fa-tag text-[10px] text-blue-500"></i>
                                    <span>{{ $item->kode_lokasi }}</span>
                                </a>
                            </td>

                            {{-- Nama Lokasi & Posisi --}}
                            <td class="py-3 px-4">
                                <a href="{{ route('admin.lokasi-arsip.show', $item) }}" class="font-bold text-slate-900 hover:text-blue-600">
                                    {{ $item->nama_lokasi }}
                                </a>
                                @if($item->baris_kolom)
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                                        <i class="fa-solid fa-layer-group text-[10px] text-slate-400"></i>
                                        <span>{{ $item->baris_kolom }}</span>
                                    </div>
                                @endif
                                @if($item->keterangan)
                                    <div class="text-[11px] text-slate-400 italic line-clamp-1 mt-0.5">
                                        {{ $item->keterangan }}
                                    </div>
                                @endif
                            </td>

                            {{-- Gedung / Ruangan --}}
                            <td class="py-3 px-3 font-medium text-slate-800">
                                {{ $item->gedung_ruang ?: '-' }}
                            </td>

                            {{-- Tipe & Kategori --}}
                            <td class="py-3 px-3">
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $item->tipe_penyimpanan }}
                                    </span>
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $item->kategori }}
                                    </span>
                                </div>
                            </td>

                            {{-- Kapasitas & Keterisian --}}
                            <td class="py-3 px-4">
                                <div class="flex items-center justify-between text-[11px] mb-1">
                                    <span class="font-bold text-slate-800">
                                        {{ $totalBerkas }} Berkas
                                    </span>
                                    @if($kapasitas > 0)
                                        <span class="text-slate-500">Maks: {{ $kapasitas }} ({{ $pct }}%)</span>
                                    @else
                                        <span class="text-slate-400">Tak Terbatas</span>
                                    @endif
                                </div>
                                @if($kapasitas > 0)
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-300 {{ $pct >= 90 ? 'bg-rose-500' : ($pct >= 75 ? 'bg-amber-500' : 'bg-blue-600') }}"
                                            style="width: {{ $pct }}%"
                                        ></div>
                                    </div>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="py-3 px-3 text-center">
                                @if($item->status)
                                    <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[9px]"></i>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    {{-- Lihat Berkas --}}
                                    <a
                                        href="{{ route('admin.lokasi-arsip.show', $item) }}"
                                        class="p-1.5 rounded-md border border-slate-200 text-slate-600 hover:text-blue-600 hover:border-blue-300 transition"
                                        title="Buka Berkas Lokasi"
                                    >
                                        <i class="fa-solid fa-folder-open text-xs"></i>
                                    </a>

                                    {{-- Cetak Label --}}
                                    <a
                                        href="{{ route('admin.lokasi-arsip.cetak-label', $item) }}"
                                        target="_blank"
                                        class="p-1.5 rounded-md border border-slate-200 text-slate-600 hover:text-indigo-600 hover:border-indigo-300 transition"
                                        title="Cetak Label Stiker Fisik"
                                    >
                                        <i class="fa-solid fa-print text-xs"></i>
                                    </a>

                                    {{-- Edit --}}
                                    <a
                                        href="{{ route('admin.lokasi-arsip.edit', $item) }}"
                                        class="p-1.5 rounded-md border border-slate-200 text-slate-600 hover:text-amber-600 hover:border-amber-300 transition"
                                        title="Edit Lokasi"
                                    >
                                        <i class="fa-solid fa-pencil text-xs"></i>
                                    </a>

                                    {{-- Hapus --}}
                                    <button
                                        type="button"
                                        @click="openDelete('{{ route('admin.lokasi-arsip.destroy', $item) }}', '{{ addslashes($item->nama_lokasi) }}')"
                                        class="p-1.5 rounded-md border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-300 transition"
                                        title="Hapus Lokasi"
                                    >
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="h-12 w-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                        <i class="fa-solid fa-warehouse text-xl"></i>
                                    </div>
                                    <p class="font-semibold text-slate-700 text-xs">Belum Ada Data Lokasi Arsip</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Tambahkan lemari, rak, atau box file penyimpanan fisik pertama Anda.</p>
                                    <a
                                        href="{{ route('admin.lokasi-arsip.create') }}"
                                        class="mt-3 inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition"
                                    >
                                        <i class="fa-solid fa-plus text-xs"></i>
                                        <span>Tambah Lokasi Sekarang</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($lokasiArsips->hasPages())
            <div class="p-3 border-t border-slate-200">
                {{ $lokasiArsips->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Hapus --}}
    <div
        x-show="deleteModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm"
    >
        <div
            x-show="deleteModal"
            @click.outside="deleteModal = false"
            class="w-full max-w-sm rounded-lg bg-white p-5 shadow-xl border border-slate-200"
        >
            <div class="flex items-center gap-3 text-rose-600 mb-3">
                <div class="h-10 w-10 rounded-full bg-rose-50 flex items-center justify-center">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Hapus Lokasi Arsip?</h3>
                    <p class="text-[11px] text-slate-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>

            <p class="text-xs text-slate-600 mb-4">
                Apakah Anda yakin ingin menghapus lokasi arsip <b class="text-slate-900" x-text="deleteName"></b>? Berkas dan pegawai yang terikat akan dilepas (status unassigned).
            </p>

            <form method="POST" :action="deleteUrl" class="flex items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    @click="deleteModal = false"
                    class="px-3.5 py-2 rounded-md border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-md bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition"
                >
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
