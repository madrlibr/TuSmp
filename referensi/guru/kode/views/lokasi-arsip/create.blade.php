@extends('layouts.admin')

@section('content')
<div class="space-y-5 w-full">
    {{-- Header & Breadcrumb --}}
    <div>
        <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition flex items-center gap-1.5 font-medium">
                <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
                <span>Dashboard</span>
            </a>
            <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
            <a href="{{ route('admin.lokasi-arsip.index') }}" class="hover:text-blue-600 transition font-medium">Master Lokasi Arsip</a>
            <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
            <span class="font-bold text-slate-800">Tambah Lokasi</span>
        </nav>
        <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">
            Tambah Lokasi Penyimpanan Arsip Fisik
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">
            Daftarkan lemari, rak, bantex, atau box file baru untuk mempermudah inventarisasi dokumen sekolah.
        </p>
    </div>

    {{-- Error Alert --}}
    @if($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700">
            <div class="flex items-center gap-2 font-bold mb-1">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>Terdapat kesalahan pada isian form:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Container --}}
    <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <form method="POST" action="{{ route('admin.lokasi-arsip.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {{-- Kode Lokasi --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kode Lokasi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="kode_lokasi"
                        value="{{ old('kode_lokasi', $suggestedCode) }}"
                        placeholder="Contoh: LMR-01, RAK-A, BX-03"
                        class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 font-mono font-bold uppercase text-slate-800"
                        required
                    >
                    <span class="text-[11px] text-slate-400 mt-1 block">Kode unik penanda fisik lemari/rak/box.</span>
                </div>

                {{-- Nama Lokasi --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama / Identitas Lokasi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="nama_lokasi"
                        value="{{ old('nama_lokasi') }}"
                        placeholder="Contoh: Lemari A - Berkas Pegawai & Guru"
                        class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                        required
                    >
                    <span class="text-[11px] text-slate-400 mt-1 block">Nama deskriptif yang mudah dipahami staf TU.</span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                {{-- Gedung / Ruangan --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gedung / Ruangan</label>
                    <input
                        type="text"
                        name="gedung_ruang"
                        value="{{ old('gedung_ruang', 'Ruang Tata Usaha (TU)') }}"
                        placeholder="Contoh: Ruang TU / Gudang Arsip"
                        class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                    >
                </div>

                {{-- Tipe Penyimpanan --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Tipe Penyimpanan <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="tipe_penyimpanan"
                        class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                        required
                    >
                        @foreach($tipeList as $tipe)
                            <option value="{{ $tipe }}" {{ old('tipe_penyimpanan') === $tipe ? 'selected' : '' }}>
                                {{ $tipe }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Kategori Berkas --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Kategori Berkas <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="kategori"
                        class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                        required
                    >
                        @foreach($kategoriList as $kat)
                            <option value="{{ $kat }}" {{ old('kategori') === $kat ? 'selected' : '' }}>
                                {{ $kat }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {{-- Baris / Rak / Posisi Spesifik --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Baris / Rak / Posisi Spesifik</label>
                    <input
                        type="text"
                        name="baris_kolom"
                        value="{{ old('baris_kolom') }}"
                        placeholder="Contoh: Baris 2 / Laci Tengah / Sekat Bawah"
                        class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                    >
                </div>

                {{-- Kapasitas Maksimal --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kapasitas Maksimal Berkas</label>
                    <div class="flex items-center gap-2">
                        <input
                            type="number"
                            name="kapasitas"
                            value="{{ old('kapasitas', 0) }}"
                            min="0"
                            placeholder="0"
                            class="w-full py-2.5 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                        >
                        <span class="text-xs text-slate-500 whitespace-nowrap">Berkas (0 = Tak Terbatas)</span>
                    </div>
                </div>
            </div>

            {{-- Keterangan / Catatan Tambahan --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Tambahan</label>
                <textarea
                    name="keterangan"
                    rows="3"
                    placeholder="Catatan tambahan mengenai isi dokumen atau instruksi penyimpanan..."
                    class="w-full py-2 px-3 text-xs rounded-md border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >{{ old('keterangan') }}</textarea>
            </div>

            {{-- Status Aktif --}}
            <div class="pt-1">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        name="status"
                        value="1"
                        {{ old('status', '1') ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                    >
                    <span class="text-xs font-medium text-slate-700">Aktifkan lokasi arsip ini untuk penempatan dokumen</span>
                </label>
            </div>

            {{-- Form Actions --}}
            <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                <a
                    href="{{ route('admin.lokasi-arsip.index') }}"
                    class="px-4 py-2.5 rounded-md border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-md bg-blue-600 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition"
                >
                    Simpan Lokasi Arsip
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
