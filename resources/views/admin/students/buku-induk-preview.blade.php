<x-app-layout>
    <x-slot name="breadcrumb">Data Siswa / Pratinjau Buku Induk</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pratinjau Buku Induk Peserta Didik</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $peserta_didik['nama_lengkap'] }} · NISN {{ $header['nisn'] }} · Format SMPN</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.students.index') }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    <span>Kembali</span>
                </a>
                <a
                    href="{{ $downloadUrl }}"
                    class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
                    <span>Download PDF</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-8">
        {{-- Sampul (Cover) --}}
        <div class="mx-auto w-full max-w-[210mm] rounded-lg bg-white p-10 text-center shadow-md ring-1 ring-slate-200 sm:p-14">
            <div class="mx-auto mb-6 flex size-24 items-center justify-center">
                <img src="{{ $school['logo_data_uri'] }}" alt="Logo Sekolah" class="max-h-24 w-auto object-contain">
            </div>
            <div class="text-lg font-bold tracking-wide text-slate-900 uppercase leading-relaxed">
                BUKU INDUK PESERTA DIDIK<br>
                SEKOLAH MENENGAH PERTAMA NEGERI<br>
                (SMPN)
            </div>
            <div class="mx-auto mt-10 max-w-md border border-slate-800 px-5 py-4 text-left text-xs">
                <table class="w-full">
                    <tr><td class="w-28 py-1">NAMA SEKOLAH</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-500 font-bold">{{ $school['name'] }}</td></tr>
                    <tr><td class="py-1">NSS/NPSN</td><td>:</td><td class="border-b border-dotted border-slate-500 font-bold">{{ $school['npsn'] }}</td></tr>
                    <tr><td class="py-1">ALAMAT</td><td>:</td><td class="border-b border-dotted border-slate-500 font-bold">{{ $school['address'] }}</td></tr>
                </table>
            </div>
            <div class="mt-14 text-base font-bold tracking-wide text-slate-900 uppercase leading-relaxed">
                DINAS PENDIDIKAN<br>
                {{ $school['region'] }}
            </div>
        </div>

        {{-- Lembar Buku Induk Peserta Didik --}}
        <div class="mx-auto w-full max-w-[210mm] rounded-lg bg-white p-6 text-xs text-slate-900 shadow-md ring-1 ring-slate-200 sm:p-10">
            <div class="mb-4 text-center">
                <div class="text-sm font-bold uppercase">II. LEMBAR BUKU INDUK PESERTA DIDIK</div>
                <div class="mt-1 text-xs uppercase">NOMOR INDUK SISWA NASIONAL / NO. INDUK SISWA SEKOLAH :</div>
                <div class="mt-1 inline-block border-b border-dotted border-slate-600 px-4 font-bold">
                    {{ $header['nisn'] }} / {{ $header['nipd'] }}
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <div class="font-bold uppercase">A. KETERANGAN TENTANG PESERTA DIDIK</div>
                    <table class="mt-1 w-full text-xs">
                        <tr><td class="w-7">1.</td><td class="w-56">Nama Lengkap Peserta Didik</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['nama_lengkap'] }}</td></tr>
                        <tr><td></td><td>Nama Panggilan</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['nama_panggilan'] }}</td></tr>
                        <tr><td></td><td class="pl-3">a. NIK / No. KK</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['nik'] }} / {{ $peserta_didik['no_kk'] }}</td></tr>
                        <tr><td>2.</td><td>Jenis Kelamin</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['jenis_kelamin'] }}</td></tr>
                        <tr><td>3.</td><td>Tempat dan Tanggal Lahir</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['ttl'] }}</td></tr>
                        <tr><td>4.</td><td>Agama / Kewarganegaraan</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['agama'] }} / {{ $peserta_didik['kewarganegaraan'] }}</td></tr>
                        <tr><td>5.</td><td>Anak keberapa</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['anak_ke'] }}</td></tr>
                        <tr><td>6.</td><td>Saudara Kandung / Tiri / Angkat</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['jumlah_saudara_kandung'] }} / {{ $peserta_didik['jumlah_saudara_tiri'] }} / {{ $peserta_didik['jumlah_saudara_angkat'] }}</td></tr>
                        <tr><td>7.</td><td>Bahasa Sehari-hari di Rumah</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $peserta_didik['bahasa_sehari_hari'] }}</td></tr>
                    </table>
                </div>

                <div>
                    <div class="font-bold uppercase">B. KETERANGAN TEMPAT TINGGAL</div>
                    <table class="mt-1 w-full text-xs">
                        <tr><td class="w-7">8.</td><td class="w-56">Alamat</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-400">{{ $tempat_tinggal['alamat'] }}</td></tr>
                        <tr><td>9.</td><td>No. Telepon / Email</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $tempat_tinggal['no_telepon'] }} / {{ $tempat_tinggal['email'] }}</td></tr>
                        <tr><td>10.</td><td>Tinggal Dengan / Jarak</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $tempat_tinggal['tinggal_dengan'] }} / {{ $tempat_tinggal['jarak_ke_sekolah'] }}</td></tr>
                    </table>
                </div>

                <div>
                    <div class="font-bold uppercase">C. KETERANGAN KESEHATAN &amp; PENDIDIKAN</div>
                    <table class="mt-1 w-full text-xs">
                        <tr><td class="w-7">11.</td><td class="w-56">Golongan Darah / TB / BB</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-400">{{ $kesehatan['golongan_darah'] }} / {{ $kesehatan['tinggi_badan'] }} cm / {{ $kesehatan['berat_badan'] }} kg</td></tr>
                        <tr><td>12.</td><td>Asal SD/MI</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $pendidikan['tamatan_dari'] }}</td></tr>
                        <tr><td>13.</td><td>Diterima di Kelas / Tanggal</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $pendidikan['diterima_kelas'] }} / {{ $pendidikan['tanggal_diterima'] }}</td></tr>
                    </table>
                </div>

                <div>
                    <div class="font-bold uppercase">D. KETERANGAN ORANG TUA / WALI</div>
                    <table class="mt-1 w-full text-xs">
                        <tr><td class="w-7">14.</td><td class="w-56">Ayah Kandung</td><td class="w-3">:</td><td class="border-b border-dotted border-slate-400">{{ $ayah['nama'] }} ({{ $ayah['pekerjaan'] }})</td></tr>
                        <tr><td>15.</td><td>Ibu Kandung</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $ibu['nama'] }} ({{ $ibu['pekerjaan'] }})</td></tr>
                        <tr><td>16.</td><td>Wali</td><td>:</td><td class="border-b border-dotted border-slate-400">{{ $wali['nama'] }} ({{ $wali['pekerjaan'] }})</td></tr>
                    </table>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-6 border-t border-slate-200 pt-6 text-center">
                <div>
                    <div class="mx-auto flex h-32 w-24 items-center justify-center overflow-hidden border border-slate-700 bg-slate-50">
                        @if (! empty($photo_masuk_data_uri))
                            <img src="{{ $photo_masuk_data_uri }}" alt="Pas Foto {{ $peserta_didik['nama_lengkap'] }}" class="h-full w-full object-cover">
                        @else
                            <span class="text-[11px] text-slate-500">Pas Foto<br>3 cm x 4 cm<br>-</span>
                        @endif
                    </div>
                    <div class="mx-auto mt-2 w-28 border border-slate-800 px-2 py-1 text-[10px]">Waktu diterima di sekolah ini</div>
                </div>
                <div>
                    <div class="mx-auto flex h-32 w-24 items-center justify-center border border-slate-700 bg-slate-50">
                        <span class="text-[11px] text-slate-500">Pas Foto<br>3 cm x 4 cm</span>
                    </div>
                    <div class="mx-auto mt-2 w-28 border border-slate-800 px-2 py-1 text-[10px]">Waktu meninggalkan sekolah ini</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
