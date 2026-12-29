@extends('layouts.admin')

@section('content')
<div class="space-y-5" x-data="{
    assignModal: false,
    selectedTab: 'gurus'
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
                <a href="{{ route('admin.lokasi-arsip.index') }}" class="hover:text-blue-600 transition font-medium">Master Lokasi Arsip</a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <span class="font-bold text-slate-800">{{ $lokasiArsip->kode_lokasi }}</span>
            </nav>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">
                    {{ $lokasiArsip->nama_lokasi }}
                </h1>
                @if($lokasiArsip->status)
                    <span class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="fa-solid fa-check text-[9px]"></i> Aktif
                    </span>
                @else
                    <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                        Nonaktif
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Rincian fisik dan inventaris berkas yang tersimpan di {{ $lokasiArsip->nama_lokasi }}.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.lokasi-arsip.cetak-label', $lokasiArsip) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-print text-indigo-600 text-xs"></i>
                <span>Cetak Label Fisik</span>
            </a>
            <a
                href="{{ route('admin.lokasi-arsip.edit', $lokasiArsip) }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-pencil text-amber-600 text-xs"></i>
                <span>Edit Lokasi</span>
            </a>
            <button
                type="button"
                @click="assignModal = true"
                class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition"
            >
                <i class="fa-solid fa-user-plus text-xs"></i>
                <span>Tempatkan Pegawai</span>
            </button>
        </div>
    </div>

    {{-- Detail Card Info --}}
    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-4">
            {{-- Identitas Utama --}}
            <div class="sm:col-span-1 border-b sm:border-b-0 sm:border-r border-slate-100 pb-4 sm:pb-0 sm:pr-4">
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Kode Fisik</span>
                <span class="text-2xl font-mono font-extrabold text-blue-700 block mt-1">
                    {{ $lokasiArsip->kode_lokasi }}
                </span>
                <div class="mt-3 space-y-1.5">
                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        {{ $lokasiArsip->tipe_penyimpanan }}
                    </span>
                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-700 border border-blue-100">
                        {{ $lokasiArsip->kategori }}
                    </span>
                </div>
            </div>

            {{-- Lokasi & Posisi --}}
            <div class="sm:col-span-1 border-b sm:border-b-0 sm:border-r border-slate-100 pb-4 sm:pb-0 sm:pr-4">
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Gedung / Ruangan</span>
                <p class="text-sm font-bold text-slate-800 mt-1">
                    {{ $lokasiArsip->gedung_ruang ?: 'Ruang Tata Usaha (TU)' }}
                </p>
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mt-3">Baris / Rak / Posisi</span>
                <p class="text-xs font-medium text-slate-700 mt-0.5">
                    {{ $lokasiArsip->baris_kolom ?: '-' }}
                </p>
            </div>

            {{-- Kapasitas & Penggunaan --}}
            <div class="sm:col-span-1 border-b sm:border-b-0 sm:border-r border-slate-100 pb-4 sm:pb-0 sm:pr-4">
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Kapasitas Penyimpanan</span>
                <div class="flex items-baseline gap-1 mt-1">
                    <span class="text-xl font-extrabold text-slate-900">{{ $lokasiArsip->total_berkas }}</span>
                    @if($lokasiArsip->kapasitas > 0)
                        <span class="text-xs text-slate-500">/ {{ $lokasiArsip->kapasitas }} Berkas</span>
                    @else
                        <span class="text-xs text-slate-400">Berkas (Tak Terbatas)</span>
                    @endif
                </div>

                @if($lokasiArsip->kapasitas > 0)
                    <div class="mt-2">
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div
                                class="h-full rounded-full {{ $lokasiArsip->persentase_kapasitas >= 90 ? 'bg-rose-500' : ($lokasiArsip->persentase_kapasitas >= 75 ? 'bg-amber-500' : 'bg-blue-600') }}"
                                style="width: {{ $lokasiArsip->persentase_kapasitas }}%"
                            ></div>
                        </div>
                        <span class="text-[11px] text-slate-500 mt-1 block">
                            {{ $lokasiArsip->persentase_kapasitas }}% terisi (sisa {{ max(0, $lokasiArsip->kapasitas - $lokasiArsip->total_berkas) }} ruang)
                        </span>
                    </div>
                @endif
            </div>

            {{-- Keterangan --}}
            <div class="sm:col-span-1">
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Keterangan / Catatan</span>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    {{ $lokasiArsip->keterangan ?: 'Tidak ada catatan tambahan untuk lokasi penyimpanan ini.' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Tabs Navigasi Berkas --}}
    <div class="flex border-b border-slate-200">
        <button
            type="button"
            @click="selectedTab = 'gurus'"
            :class="selectedTab === 'gurus' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
            class="py-2.5 px-4 text-xs border-b-2 transition flex items-center gap-2"
        >
            <i class="fa-solid fa-users text-xs"></i>
            <span>Daftar Guru & Pegawai</span>
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] text-slate-600 font-mono">{{ $gurus->total() }}</span>
        </button>
        <button
            type="button"
            @click="selectedTab = 'dokumens'"
            :class="selectedTab === 'dokumens' ? 'border-blue-600 text-blue-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 font-medium'"
            class="py-2.5 px-4 text-xs border-b-2 transition flex items-center gap-2"
        >
            <i class="fa-solid fa-file-lines text-xs"></i>
            <span>Berkas Dokumen Terkait</span>
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] text-slate-600 font-mono">{{ $dokumens->total() }}</span>
        </button>
    </div>

    {{-- TAB 1: Daftar Pegawai --}}
    <div x-show="selectedTab === 'gurus'" class="space-y-3">
        <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-3 w-12 text-center">No</th>
                            <th class="py-3 px-4">Nama Pegawai & NIP</th>
                            <th class="py-3 px-3">Jabatan & Status</th>
                            <th class="py-3 px-3">Pangkat / Golongan</th>
                            <th class="py-3 px-3">Kelengkapan Dokumen Pokok</th>
                            <th class="py-3 px-4 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($gurus as $index => $guru)
                            @php
                                $dokumenList = $guru->dokumens->pluck('kategori_dokumen')->toArray();
                                $hasSk = in_array('sk_pengangkatan', $dokumenList);
                                $hasKarpeg = in_array('karpeg', $dokumenList) || !empty($guru->karpeg);
                                $hasBpjs = in_array('bpjs', $dokumenList) || !empty($guru->nomor_bpjs);
                                $hasIjazah = in_array('ijazah', $dokumenList);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-3 text-center font-bold text-slate-800">
                                    {{ $gurus->firstItem() + $index }}
                                </td>

                                {{-- Nama & NIP --}}
                                <td class="py-3 px-4">
                                    <a href="{{ route('admin.guru.berkas', $guru) }}" class="font-bold text-blue-700 hover:text-blue-900 hover:underline">
                                        {{ $guru->nama_gelar }}
                                    </a>
                                    <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                        {{ $guru->nip ?: ($guru->nuptk ?: ($guru->nip_yayasan ?: 'NIK: ' . ($guru->nik ?? '-'))) }}
                                    </div>
                                </td>

                                {{-- Jabatan --}}
                                <td class="py-3 px-3">
                                    <span class="font-medium text-slate-800">{{ $guru->jabatan ?? '-' }}</span>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $guru->status_kepegawaian ?? '-' }}</div>
                                </td>

                                {{-- Pangkat / Golongan --}}
                                <td class="py-3 px-3 font-mono font-medium text-slate-700">
                                    {{ $guru->pangkat_golongan ?: '-' }}
                                </td>

                                {{-- Kelengkapan Dokumen --}}
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-1.5 flex-wrap text-[10px]">
                                        <span class="px-1.5 py-0.5 rounded border {{ $hasSk ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="SK Pengangkatan">SK</span>
                                        <span class="px-1.5 py-0.5 rounded border {{ $hasKarpeg ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="Kartu Pegawai">Karpeg</span>
                                        <span class="px-1.5 py-0.5 rounded border {{ $hasBpjs ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="BPJS">BPJS</span>
                                        <span class="px-1.5 py-0.5 rounded border {{ $hasIjazah ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="Ijazah">Ijazah</span>
                                    </div>
                                </td>

                                {{-- Aksi Keluarkan --}}
                                <td class="py-3 px-4 text-center">
                                    <form method="POST" action="{{ route('admin.lokasi-arsip.remove-pegawai', [$lokasiArsip, $guru]) }}" class="remove-pegawai-arsip-form" data-nama="{{ $guru->nama_lengkap }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex cursor-pointer items-center gap-1 px-2.5 py-1 rounded text-[11px] font-medium border border-rose-200 text-rose-600 hover:bg-rose-50 transition"
                                            title="Keluarkan dari lokasi"
                                        >
                                            <i class="fa-solid fa-arrow-right-from-bracket text-[10px]"></i>
                                            <span>Lepas</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    Belum ada berkas pegawai yang tersimpan di lokasi arsip ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($gurus->hasPages())
                <div class="p-3 border-t border-slate-200">
                    {{ $gurus->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- TAB 2: Dokumen Terkait --}}
    <div x-show="selectedTab === 'dokumens'" class="space-y-3">
        <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-3 w-12 text-center">No</th>
                            <th class="py-3 px-4">Nama Dokumen</th>
                            <th class="py-3 px-3">Kategori Dokumen</th>
                            <th class="py-3 px-3">Pegawai Terkait</th>
                            <th class="py-3 px-3">Nomor / Tanggal</th>
                            <th class="py-3 px-4 text-center w-28">File Digital</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($dokumens as $index => $dok)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-3 text-center font-bold text-slate-800">
                                    {{ $dokumens->firstItem() + $index }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-900">
                                    {{ $dok->nama_dokumen }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $dok->kategori_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-medium text-blue-700">
                                    {{ $dok->guru?->nama_gelar ?? '-' }}
                                </td>
                                <td class="py-3 px-3 text-slate-600 font-mono text-[11px]">
                                    {{ $dok->nomor_dokumen ?: '-' }}
                                    @if($dok->tanggal_terbit)
                                        <div class="text-[10px] text-slate-400 font-sans mt-0.5">
                                            {{ $dok->tanggal_terbit->translatedFormat('d F Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($dok->file_url)
                                        <a
                                            href="{{ $dok->file_url }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded text-[11px] font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 transition"
                                        >
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                            <span>Lihat</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400 text-[11px]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    Belum ada berkas dokumen digital yang dipetakan ke lokasi fisik ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($dokumens->hasPages())
                <div class="p-3 border-t border-slate-200">
                    {{ $dokumens->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Tempatkan Pegawai --}}
    <div
        x-show="assignModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm"
    >
        <div
            x-show="assignModal"
            @click.outside="assignModal = false"
            class="w-full max-w-lg rounded-lg bg-white p-5 shadow-xl border border-slate-200"
        >
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-3">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-blue-600"></i>
                    <h3 class="text-sm font-bold text-slate-900">Tempatkan Pegawai ke Lokasi Ini</h3>
                </div>
                <button type="button" @click="assignModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <p class="text-xs text-slate-600 mb-3">
                Pilih satu atau beberapa pegawai untuk dipetakan ke lokasi <b class="text-blue-700 font-mono">[{{ $lokasiArsip->kode_lokasi }}] {{ $lokasiArsip->nama_lokasi }}</b>.
            </p>

            <form method="POST" action="{{ route('admin.lokasi-arsip.assign-pegawai', $lokasiArsip) }}" class="space-y-4">
                @csrf

                <div class="max-h-64 overflow-y-auto border border-slate-200 rounded-md divide-y divide-slate-100 p-1">
                    @forelse($unassignedGurus as $g)
                        <label class="flex items-center gap-2.5 p-2 hover:bg-slate-50 cursor-pointer rounded">
                            <input
                                type="checkbox"
                                name="guru_ids[]"
                                value="{{ $g->id }}"
                                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <div class="text-xs">
                                <span class="font-bold text-slate-800">{{ $g->nama_lengkap }}</span>
                                <span class="text-slate-400 font-mono text-[11px] block">
                                    {{ $g->nip ?: ($g->nuptk ?: ($g->nip_yayasan ?: 'NIK: ' . ($g->nik ?? '-'))) }} &bull; {{ $g->jabatan ?? 'Pegawai' }}
                                </span>
                            </div>
                        </label>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-400">
                            Semua pegawai saat ini sudah memiliki penempatan lokasi arsip fisik.
                        </div>
                    @endforelse
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        @click="assignModal = false"
                        class="px-3.5 py-2 rounded-md border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-md bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700 transition"
                    >
                        Simpan Penempatan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.remove-pegawai-arsip-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const nama = form.getAttribute('data-nama') || 'pegawai ini';

            if (typeof window.Swal === 'function') {
                window.Swal.fire({
                    title: 'Lepas berkas pegawai?',
                    text: 'Keluarkan berkas ' + nama + ' dari lokasi penyimpanan ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, lepas',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (window.confirm('Keluarkan berkas ' + nama + ' dari lokasi ini?')) {
                form.submit();
            }
        });
    });
</script>
@endsection
