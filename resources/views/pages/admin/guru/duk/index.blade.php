@extends('layouts.admin')

@section('content')
<div class="space-y-5" x-data="{
    filterOpen: false,
}">
    {{-- Header & Breadcrumbs --}}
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
                <span class="font-bold text-slate-800">Daftar Urut Kepangkatan (DUK)</span>
            </nav>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg font-bold tracking-tight text-slate-900 md:text-xl">
                    Daftar Urut Kepangkatan (DUK) Pegawai
                </h1>
                <span class="text-xs font-medium text-slate-400">({{ $totalPegawai }})</span>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-2 flex-wrap">
            <a
                href="{{ route('admin.guru.duk.cetak', request()->query()) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition"
            >
                <i class="fa-solid fa-print text-slate-500 text-xs"></i>
                <span>Cetak DUK Kedinasan</span>
            </a>

            <a
                href="{{ route('admin.guru.duk.export', request()->query()) }}"
                class="inline-flex items-center gap-1.5 rounded-md border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 shadow-sm hover:bg-emerald-100 transition"
            >
                <i class="fa-solid fa-file-excel text-emerald-600 text-xs"></i>
                <span>Ekspor CSV / Excel</span>
            </a>

            <a
                href="{{ route('admin.guru.create') }}"
                class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 transition"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Tambah Pegawai</span>
            </a>
        </div>
    </div>

    {{-- Statistik Ringkas DUK --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">Total Pegawai</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalPegawai) }}</span>
        </div>
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">PNS / PPPK</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalPnsPppk) }}</span>
        </div>
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">Tetap Yayasan (GTY/PTY)</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalGty) }}</span>
        </div>
        <div class="p-3.5 rounded-lg border border-slate-200 bg-white shadow-sm">
            <span class="text-xs font-medium text-slate-500 block">Honorer & Kontrak</span>
            <span class="text-xl font-bold text-slate-900 mt-1 block">{{ number_format($totalHonorer) }}</span>
        </div>
    </div>

    {{-- Filter & Pencarian Bar --}}
    <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-3">
        <form method="GET" action="{{ route('admin.guru.duk.index') }}" class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                {{-- Search Box --}}
                <div class="md:col-span-5 relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama, NIP, NUPTK, jabatan, golongan..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400"
                    >
                </div>

                {{-- Status Kepegawaian --}}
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

                {{-- Golongan Filter --}}
                <div class="md:col-span-2">
                    <select
                        name="golongan"
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                    >
                        <option value="">Semua Golongan</option>
                        <option value="IV/" {{ request('golongan') === 'IV/' ? 'selected' : '' }}>Golongan IV (a-e)</option>
                        <option value="III/" {{ request('golongan') === 'III/' ? 'selected' : '' }}>Golongan III (a-d)</option>
                        <option value="II/" {{ request('golongan') === 'II/' ? 'selected' : '' }}>Golongan II (a-d)</option>
                        <option value="I/" {{ request('golongan') === 'I/' ? 'selected' : '' }}>Golongan I (a-d)</option>
                    </select>
                </div>

                {{-- Tombol Filter --}}
                <div class="md:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="w-full py-2 px-3 text-xs font-medium rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition text-center"
                    >
                        Terapkan
                    </button>
                    @if(request()->anyFilled(['search', 'status_kepegawaian', 'golongan', 'jabatan', 'status_aktif']))
                        <a
                            href="{{ route('admin.guru.duk.index') }}"
                            class="py-2 px-3 text-xs font-medium rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 transition"
                            title="Reset Filter"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel DUK Utama --}}
    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-12 text-center">No Urut</th>
                        <th class="py-3 px-4">Nama Lengkap & NIP / NUPTK</th>
                        <th class="py-3 px-3">Pangkat / Gol. (TMT)</th>
                        <th class="py-3 px-3">Jabatan (TMT)</th>
                        <th class="py-3 px-3 text-center">Masa Kerja</th>
                        <th class="py-3 px-3">Pendidikan Terakhir</th>
                        <th class="py-3 px-3">Tempat, Tgl Lahir (Usia)</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawais as $index => $pegawai)
                        <tr class="hover:bg-slate-50/80 transition">
                            {{-- No Urut DUK --}}
                            <td class="py-3 px-3 text-center font-bold text-slate-900 font-mono">
                                {{ $pegawais->firstItem() + $index }}
                            </td>

                            {{-- Nama & NIP --}}
                            <td class="py-3 px-4">
                                <a href="{{ route('admin.guru.show', $pegawai) }}" class="font-bold text-blue-600 hover:text-blue-800 hover:underline">
                                    {{ $pegawai->nama_gelar }}
                                </a>
                                <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                    @if($pegawai->nip)
                                        <span>NIP: {{ $pegawai->nip }}</span>
                                    @elseif($pegawai->nuptk)
                                        <span>NUPTK: {{ $pegawai->nuptk }}</span>
                                    @elseif($pegawai->nip_yayasan)
                                        <span>NIPY: {{ $pegawai->nip_yayasan }}</span>
                                    @else
                                        <span>NIK: {{ $pegawai->nik ?? '-' }}</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $pegawai->status_kepegawaian }}
                                </div>
                            </td>

                            {{-- Pangkat / Golongan & TMT --}}
                            <td class="py-3 px-3">
                                @if($pegawai->pangkat_golongan)
                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200">
                                        {{ $pegawai->pangkat_golongan }}
                                    </span>
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        TMT: {{ $pegawai->tmt_golongan ? $pegawai->tmt_golongan->translatedFormat('d/m/Y') : '-' }}
                                    </div>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">- Non Golongan -</span>
                                @endif
                            </td>

                            {{-- Jabatan & TMT --}}
                            <td class="py-3 px-3">
                                <span class="font-medium text-slate-900 block">{{ $pegawai->jabatan ?? '-' }}</span>
                                <span class="text-[11px] text-slate-500 block mt-0.5">
                                    TMT: {{ $pegawai->tmt_jabatan ? $pegawai->tmt_jabatan->translatedFormat('d/m/Y') : ($pegawai->tmt_kerja ? $pegawai->tmt_kerja->translatedFormat('d/m/Y') : '-') }}
                                </span>
                            </td>

                            {{-- Masa Kerja --}}
                            <td class="py-3 px-3 text-center">
                                <span class="font-bold text-slate-800 block">
                                    {{ $pegawai->masa_kerja_tahun ?? 0 }} Thn
                                </span>
                                <span class="text-[11px] text-slate-500 block">
                                    {{ $pegawai->masa_kerja_bulan ?? 0 }} Bln
                                </span>
                            </td>

                            {{-- Pendidikan --}}
                            <td class="py-3 px-3">
                                <span class="font-semibold text-slate-800 block">{{ $pegawai->pendidikan_terakhir ?? '-' }}</span>
                                <span class="text-[11px] text-slate-500 block truncate max-w-[180px]">
                                    {{ $pegawai->jurusan_prodi ?? '-' }}
                                </span>
                                @if($pegawai->tahun_lulus)
                                    <span class="text-[10px] text-slate-400 block">Lulus {{ $pegawai->tahun_lulus }}</span>
                                @endif
                            </td>

                            {{-- Tempat/Tgl Lahir & Usia --}}
                            <td class="py-3 px-3">
                                <span class="text-slate-700 block">
                                    {{ $pegawai->tempat_lahir ?? '-' }}, {{ $pegawai->tanggal_lahir ? $pegawai->tanggal_lahir->translatedFormat('d/m/Y') : '-' }}
                                </span>
                                <span class="text-[11px] text-slate-500 block mt-0.5">
                                    Usia: {{ $pegawai->tanggal_lahir ? $pegawai->tanggal_lahir->age . ' Thn' : '-' }}
                                </span>
                            </td>

                            {{-- Status Aktif --}}
                            <td class="py-3 px-3 text-center">
                                @if($pegawai->status_aktif)
                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a
                                        href="{{ route('admin.guru.show', $pegawai) }}"
                                        class="p-1.5 rounded text-slate-600 hover:text-blue-600 hover:bg-slate-100 transition"
                                        title="Lihat Buku Induk"
                                    >
                                        <i class="fa-solid fa-address-book text-xs"></i>
                                    </a>
                                    <a
                                        href="{{ route('admin.guru.edit', $pegawai) }}"
                                        class="p-1.5 rounded text-slate-600 hover:text-amber-600 hover:bg-slate-100 transition"
                                        title="Edit Pegawai"
                                    >
                                        <i class="fa-solid fa-pencil text-xs"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data pegawai yang sesuai dengan kriteria filter DUK.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($pegawais->hasPages())
            <div class="p-3 border-t border-slate-200 bg-slate-50">
                {{ $pegawais->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
