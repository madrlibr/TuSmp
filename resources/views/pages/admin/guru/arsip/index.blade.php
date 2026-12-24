@extends('layouts.admin')

@section('content')
<div class="space-y-5" x-data="{
    lokasiModal: false,
    selectedGuruId: '',
    selectedGuruName: '',
    currentLokasi: '',
    actionUrl: '',

    openLokasiModal(guruId, guruName, lokasi, url) {
        this.selectedGuruId = guruId;
        this.selectedGuruName = guruName;
        this.currentLokasi = lokasi || '';
        this.actionUrl = url;
        this.lokasiModal = true;
    }
}">
    {{-- Breadcrumb & Title --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition flex items-center gap-1.5 font-medium">
                    <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <a href="{{ route('admin.guru.index') }}" class="hover:text-blue-600 transition font-medium">Pegawai & Guru</a>
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-300"></i>
                <span class="font-bold text-slate-800">Arsip & Berkas Pegawai</span>
            </nav>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">
                    Pengelolaan Arsip & Dokumen Pegawai
                </h1>
                <span class="text-xs font-medium text-slate-400">({{ $totalPegawai }})</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.berkas-guru.index') }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-file-shield text-slate-500 text-xs"></i>
                <span>Master Berkas Guru</span>
            </a>
            <a
                href="{{ route('admin.lokasi-arsip.index') }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-warehouse text-slate-500 text-xs"></i>
                <span>Kelola Lokasi Arsip</span>
            </a>
            <a
                href="{{ route('admin.guru.index') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition"
            >
                <i class="fa-solid fa-users text-xs"></i>
                <span>Data Guru & Pegawai</span>
            </a>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 text-xs font-medium flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Statistik Ringkas Arsip --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">Total Pegawai</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalPegawai) }}</span>
        </div>
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">Berkas Digital Terunggah</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalBerkasDigital) }}</span>
        </div>
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">Arsip Fisik Terdata</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalArsipFisikTerdata) }}</span>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <form method="GET" action="{{ route('admin.guru.arsip.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5 relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari nama pegawai, NIP, atau lokasi arsip fisik..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400"
                >
            </div>

            <div class="md:col-span-3">
                <select
                    name="status_kepegawaian"
                    class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Status Kepegawaian</option>
                    @foreach($kepegawaianList as $status)
                        <option value="{{ $status }}" {{ request('status_kepegawaian') === $status ? 'selected' : '' }}>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <select
                    name="status_lokasi"
                    class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Lokasi Fisik</option>
                    <option value="terisi" {{ request('status_lokasi') === 'terisi' ? 'selected' : '' }}>Sudah Diberi Lokasi</option>
                    <option value="kosong" {{ request('status_lokasi') === 'kosong' ? 'selected' : '' }}>Belum Ada Lokasi</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button
                    type="submit"
                    class="w-full py-2 px-3 text-xs font-medium rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition text-center"
                >
                    Terapkan
                </button>
                @if(request()->anyFilled(['search', 'status_kepegawaian', 'status_lokasi']))
                    <a
                        href="{{ route('admin.guru.arsip.index') }}"
                        class="py-2 px-3 text-xs font-medium rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 transition"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Monitoring Arsip Pegawai --}}
    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama Pegawai & No. Induk</th>
                        <th class="py-3 px-3">Status Kepegawaian</th>
                        <th class="py-3 px-3">Lokasi Arsip Fisik</th>
                        <th class="py-3 px-3">Kelengkapan Dokumen Pokok</th>
                        <th class="py-3 px-3 text-center">Berkas Digital</th>
                        <th class="py-3 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawais as $index => $pegawai)
                        @php
                            $dokumenKategoriList = $pegawai->dokumens->pluck('kategori_dokumen')->toArray();
                            $hasSk = in_array('sk_pengangkatan', $dokumenKategoriList);
                            $hasKarpeg = in_array('karpeg', $dokumenKategoriList) || !empty($pegawai->karpeg);
                            $hasBpjs = in_array('bpjs', $dokumenKategoriList) || !empty($pegawai->nomor_bpjs);
                            $hasTaspen = in_array('taspen', $dokumenKategoriList) || !empty($pegawai->nomor_taspen);
                            $hasIjazah = in_array('ijazah', $dokumenKategoriList);
                            $hasKtpKk = in_array('ktp', $dokumenKategoriList) || in_array('kk', $dokumenKategoriList) || !empty($pegawai->nik);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-3 text-center font-bold text-slate-800">
                                {{ $pegawais->firstItem() + $index }}
                            </td>

                            {{-- Nama & NIP --}}
                            <td class="py-3 px-4">
                                <a href="{{ route('admin.guru.berkas', $pegawai) }}" class="font-bold text-blue-600 hover:text-blue-800 hover:underline">
                                    {{ $pegawai->nama_gelar }}
                                </a>
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                    {{ $pegawai->nip ?: ($pegawai->nuptk ?: ($pegawai->nip_yayasan ?: 'NIK: ' . ($pegawai->nik ?? '-'))) }}
                                </div>
                            </td>

                            {{-- Status Kepegawaian --}}
                            <td class="py-3 px-3">
                                <span class="font-medium text-slate-800">{{ $pegawai->status_kepegawaian }}</span>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $pegawai->jabatan }}</div>
                            </td>

                            {{-- Lokasi Arsip Fisik --}}
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    @if($pegawai->lokasi_arsip_fisik)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-slate-100 text-slate-800 font-mono text-[11px] border border-slate-200">
                                            <i class="fa-solid fa-box-archive text-slate-500 text-[10px]"></i>
                                            <span>{{ $pegawai->lokasi_arsip_fisik }}</span>
                                        </span>
                                    @else
                                        <span class="text-amber-600 text-[11px] italic">Belum diatur</span>
                                    @endif

                                    <button
                                        type="button"
                                        @click="openLokasiModal({{ $pegawai->id }}, '{{ addslashes($pegawai->nama_lengkap) }}', '{{ addslashes($pegawai->lokasi_arsip_fisik ?? '') }}', '{{ route('admin.guru.arsip.lokasi', $pegawai) }}')"
                                        class="p-1 text-slate-400 hover:text-blue-600 transition"
                                        title="Ubah Lokasi Fisik"
                                    >
                                        <i class="fa-solid fa-pencil text-[10px]"></i>
                                    </button>
                                </div>
                            </td>

                            {{-- Kelengkapan Dokumen Pokok --}}
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-1.5 flex-wrap text-[10px]">
                                    <span class="px-1.5 py-0.5 rounded border {{ $hasSk ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="SK Pengangkatan">
                                        SK
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded border {{ $hasKarpeg ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="Kartu Pegawai">
                                        Karpeg
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded border {{ $hasTaspen ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="Taspen">
                                        Taspen
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded border {{ $hasBpjs ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="BPJS">
                                        BPJS
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded border {{ $hasIjazah ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="Ijazah">
                                        Ijazah
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded border {{ $hasKtpKk ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-semibold' : 'bg-slate-50 text-slate-400 border-slate-200' }}" title="KTP/KK">
                                        KTP/KK
                                    </span>
                                </div>
                            </td>

                            {{-- Jumlah Berkas Digital --}}
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $pegawai->dokumens->count() > 0 ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500' }}">
                                    <i class="fa-regular fa-file text-[10px]"></i>
                                    <span>{{ $pegawai->dokumens->count() }} file</span>
                                </span>
                            </td>

                            {{-- Aksi --}}
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a
                                        href="{{ route('admin.guru.berkas', $pegawai) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100 font-medium text-[11px] transition"
                                    >
                                        <i class="fa-solid fa-folder-open text-[10px]"></i>
                                        <span>Lemari Berkas</span>
                                    </a>

                                    <a
                                        href="{{ route('admin.guru.cetak-buku-induk', $pegawai) }}"
                                        target="_blank"
                                        class="p-1.5 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-50 transition"
                                        title="Cetak Buku Induk"
                                    >
                                        <i class="fa-solid fa-print text-xs"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data pegawai yang sesuai dengan pencarian arsip.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pegawais->hasPages())
            <div class="p-3 border-t border-slate-200 bg-slate-50">
                {{ $pegawais->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Atur Lokasi Arsip Fisik --}}
    <div
        x-show="lokasiModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
        style="display: none;"
    >
        <div
            x-show="lokasiModal"
            @click.outside="lokasiModal = false"
            class="w-full max-w-md rounded-lg bg-white p-5 shadow-xl border border-slate-200"
        >
            <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                <h3 class="text-sm font-bold text-slate-900">Atur Lokasi Arsip Fisik</h3>
                <button type="button" @click="lokasiModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <p class="text-xs text-slate-600 mb-3">
                Tentukan kode lemari, rak, atau nomor bantex tempat map dokumen fisik milik <b class="text-slate-900" x-text="selectedGuruName"></b> disimpan.
            </p>

            <form method="POST" :action="actionUrl" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode / Nomor Lokasi Arsip Fisik</label>
                    <input
                        type="text"
                        name="lokasi_arsip_fisik"
                        x-model="currentLokasi"
                        list="lokasi-arsip-list"
                        placeholder="Contoh: Lemari A / Bantex 02 / Rak 3"
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 font-mono"
                        required
                    >
                    <datalist id="lokasi-arsip-list">
                        @if(isset($lokasiArsipList))
                            @foreach($lokasiArsipList as $loc)
                                <option value="{{ $loc->nama_lokasi }}">[{{ $loc->kode_lokasi }}] {{ $loc->gedung_ruang ? '('.$loc->gedung_ruang.')' : '' }}</option>
                            @endforeach
                        @endif
                    </datalist>
                    <span class="text-[11px] text-slate-400 mt-1 block">Ketik bebas atau pilih lokasi yang terdaftar di Master Lokasi Arsip.</span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        @click="lokasiModal = false"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700 transition"
                    >
                        Simpan Lokasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
