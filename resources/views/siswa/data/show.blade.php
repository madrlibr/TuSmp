<x-app-layout>
    <x-slot name="breadcrumb">Data Diri Siswa</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Data Diri Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Lihat data diri, alamat, akademik, orang tua, kesehatan, dan bantuan Anda.</p>
        </div>
    </x-slot>

    @php
        $tanggalLahir = $student->tanggal_lahir ? $student->tanggal_lahir->translatedFormat('d F Y') : '-';
        $kelasLabel = $student->kelas?->nama_kelas ?? '-';
        $tingkatLabel = $student->kelas?->tingkat?->nama_tingkat ?? '-';
        $namaSekolah = config('school.name');

        $tabData = [
            'Pribadi & Alamat' => [
                'Nama Panggilan' => $student->nama_panggilan,
                'NIK / NO. KK' => trim(($student->nik ?? '-').' / '.($student->no_kk ?? '-'), ' /'),
                'Tempat, Tanggal Lahir' => trim(($student->tempat_lahir ?? '').', '.$tanggalLahir, ', '),
                'Jenis Kelamin' => $student->jenis_kelamin === 'L' ? 'Laki-laki' : ($student->jenis_kelamin === 'P' ? 'Perempuan' : '-'),
                'Agama / Kewarganegaraan' => trim(($student->agama ?? '-').' / '.($student->kewarganegaraan ?? '-'), ' /'),
                'Telepon & Email' => trim(($student->no_telepon ?? '-').' · '.($student->email ?? '-'), ' ·'),
                'Alamat' => $student->alamat,
                'RT / RW / Dusun' => trim(($student->rt ?? '-').' / '.($student->rw ?? '-').' / '.($student->dusun ?? '-'), ' /'),
                'Kelurahan / Kecamatan' => trim(($student->kelurahan ?? '-').' / '.($student->kecamatan ?? '-'), ' /'),
                'Kode Pos' => $student->kode_pos,
            ],
            'Akademik & Asal' => [
                'NISN' => $student->nisn,
                'NIPD' => $student->nipd,
                'Kelas' => $kelasLabel,
                'Tingkat' => $tingkatLabel,
                'Tamatan SD/MI' => $student->tamatan_sd_mi,
                'Tanggal Lulus SD' => $student->tanggal_lulus_sd?->translatedFormat('d F Y'),
                'Pindahan Dari Sekolah' => $student->pindahan_dari_sekolah,
                'Alasan Pindah' => $student->alasan_pindahan,
                'Tanggal Diterima' => $student->tanggal_diterima?->translatedFormat('d F Y'),
            ],
            'Orang Tua' => [
                'Nama Ayah' => $student->ayah_nama,
                'Pekerjaan Ayah' => $student->ayah_pekerjaan,
                'No. WA Ayah' => $student->ayah_no_wa,
                'Nama Ibu' => $student->ibu_nama,
                'Pekerjaan Ibu' => $student->ibu_pekerjaan,
                'No. WA Ibu' => $student->ibu_no_wa,
                'Nama Wali' => $student->wali_nama,
                'Pekerjaan Wali' => $student->wali_pekerjaan,
            ],
            'Kesehatan' => [
                'Golongan Darah' => $student->golongan_darah,
                'Tinggi Badan' => $student->tinggi_badan_cm ? $student->tinggi_badan_cm.' cm' : null,
                'Berat Badan' => $student->berat_badan_kg ? $student->berat_badan_kg.' kg' : null,
                'Lingkar Kepala' => $student->lingkar_kepala_cm ? $student->lingkar_kepala_cm.' cm' : null,
                'Penyakit Pernah Diderita' => $student->penyakit_pernah_diderita,
                'Kelainan Jasmani' => $student->kelainan_jasmani,
            ],
            'Bantuan' => [
                'Penerima KIP' => $student->penerima_kip ? 'Ya' : 'Tidak',
                'Nomor KIP' => $student->nomor_kip,
                'Nama di KIP' => $student->nama_di_kip,
                'Layak PIP' => $student->layak_pip ? 'Ya' : 'Tidak',
                'Alasan Layak PIP' => $student->alasan_layak_pip,
                'Bank' => $student->bank,
                'Nomor Rekening' => $student->nomor_rekening_bank,
                'Rekening Atas Nama' => $student->rekening_atas_nama,
            ],
        ];
    @endphp

    <div class="mx-auto max-w-4xl space-y-4" x-data="{ tab: @js(array_key_first($tabData)) }">
        <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-slate-200/80 print:shadow-none">
            <div class="flex flex-col items-center border-b border-slate-200 bg-slate-50/70 px-5 py-6 text-center sm:flex-row sm:text-left">
                <div class="relative">
                    <div class="flex size-24 items-center justify-center overflow-hidden rounded-full bg-white text-3xl font-semibold text-slate-300 ring-4 ring-white shadow-sm">
                        @if ($student->avatarUrl())
                            <img src="{{ $student->avatarThumbUrl() }}" alt="{{ $student->nama }}" class="size-full object-cover" />
                        @else
                            ?
                        @endif
                    </div>
                    <span class="absolute right-1 bottom-1 size-4 rounded-full border-2 border-white bg-emerald-500" aria-label="Status aktif"></span>
                </div>

                <div class="mt-4 min-w-0 flex-1 sm:mt-0 sm:ml-6">
                    <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                        <h2 class="text-xl font-bold text-slate-900">{{ $student->nama }}</h2>
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Aktif</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">
                        NISN: <span class="font-mono text-slate-700">{{ $student->nisn ?? '-' }}</span>
                        &nbsp;|&nbsp; NIPD: <span class="font-mono text-slate-700">{{ $student->nipd ?? '-' }}</span>
                    </p>
                    <div class="mt-2 flex flex-wrap justify-center gap-2 sm:justify-start">
                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $tingkatLabel }}</span>
                        <span class="inline-flex items-center rounded-md bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800">{{ $kelasLabel }}</span>
                    </div>

                    <div class="mt-4 max-w-md">
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="text-slate-500">KELENGKAPAN DATA</span>
                            <span class="text-blue-800">{{ $persentase }}%</span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $persentase }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-blue-800 transition-[width] duration-700 ease-out" style="width: {{ $persentase }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 p-4 print:hidden">
                <button type="button" onclick="window.print()" class="inline-flex min-h-11 flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    Cetak Biodata
                </button>
                <a href="{{ route('siswa.data.edit') }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    Edit Biodata
                </a>
            </div>
        </section>

        <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80 print:shadow-none">
            <div class="no-scrollbar flex gap-1 overflow-x-auto border-b border-slate-200 px-3 pt-2" role="tablist" aria-label="Bagian data siswa">
                @foreach (array_keys($tabData) as $namaTab)
                    <button
                        type="button"
                        role="tab"
                        @click="tab = @js($namaTab)"
                        :aria-selected="tab === @js($namaTab)"
                        :class="tab === @js($namaTab) ? 'border-blue-800 text-blue-800' : 'border-transparent text-slate-500 hover:text-slate-800'"
                        class="min-h-11 shrink-0 cursor-pointer border-b-2 px-3 text-sm font-medium transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-800"
                    >
                        {{ $namaTab }}
                    </button>
                @endforeach
            </div>

            @foreach ($tabData as $namaTab => $baris)
                <div x-show="tab === @js($namaTab)" x-cloak x-transition.opacity.duration.150ms class="p-5 sm:p-6" role="tabpanel">
                    <h3 class="mb-4 border-b border-slate-200 pb-3 text-base font-semibold text-slate-900">{{ $namaTab }}</h3>
                    <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                        @forelse ($baris as $label => $nilai)
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{{ $label }}</dt>
                                <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $nilai && $nilai !== '-' ? $nilai : '-' }}</dd>
                            </div>
                        @empty
                        @endforelse
                    </dl>
                </div>
            @endforeach
        </div>

        <p class="text-center text-xs text-slate-400 print:hidden">{{ $namaSekolah }} · Data diri siswa</p>
    </div>

    <style>
        @media print {
            #tu-sidebar, header, .no-print { display: none !important; }
            main { padding: 0 !important; }
            .class-sheet, section, div { box-shadow: none !important; }
        }
    </style>
</x-app-layout>
