<x-app-layout>
    <x-slot name="breadcrumb">Data Diri Siswa / Cetak Biodata</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Biodata Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">Pratinjau cetak biodata resmi.</p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                Cetak
            </button>
        </div>
    </x-slot>

    @php
        $tanggalLahir = $student->tanggal_lahir ? $student->tanggal_lahir->translatedFormat('d F Y') : '-';
        $tanggalCetak = now('Asia/Jakarta')->translatedFormat('d F Y H:i');
        $lengkap = $persentase >= 100;
        $belumAda = $dokumens->filter(fn ($d) => ! in_array($d->id, $sudahDiunggah))->pluck('name')->all();
    @endphp

    <style>
        @page { size: A4 portrait; margin: 12mm; }
        .biodata { max-width: 210mm; margin: 0 auto; padding: 12mm; background: #fff; border: 1px solid #e2e8f0; }
        .bd-judul { text-align: center; font-size: 13pt; font-weight: 800; letter-spacing: .4pt; color: #0f172a; border-bottom: 1px solid #0f172a; padding-bottom: 4mm; }
        .bd-sub { display: flex; align-items: flex-start; justify-content: space-between; margin: 5mm 0 4mm; }
        .bd-sub h2 { font-size: 10pt; font-weight: 800; text-transform: uppercase; color: #0f172a; margin: 0; }
        .bd-sub p { font-size: 7pt; color: #64748b; margin: 1mm 0 0; }
        .bd-badge { border: .5mm solid #f59e0b; border-radius: 2mm; padding: 1.5mm 3mm; text-align: center; color: #b45309; }
        .bd-badge strong { display: block; font-size: 8pt; }
        .bd-badge span { font-size: 6.5pt; }
        .bd-profil { display: table; width: 100%; margin-bottom: 5mm; }
        .bd-foto { display: table-cell; width: 28mm; vertical-align: top; }
        .bd-foto-box { width: 26mm; height: 32mm; border: .3mm solid #cbd5e1; background: #f8fafc; display: flex; align-items: center; justify-content: center; color: #94a3b8; overflow: hidden; }
        .bd-foto-box img { width: 100%; height: 100%; object-fit: cover; }
        .bd-identitas { display: table-cell; vertical-align: top; padding-left: 6mm; font-size: 8pt; line-height: 1.65; }
        .bd-baris { display: table; width: 100%; }
        .bd-kunci { display: table-cell; width: 44mm; color: #334155; }
        .bd-titik { display: table-cell; width: 6mm; }
        .bd-nilai { display: table-cell; color: #0f172a; font-weight: 600; }
        .bd-section { background: #e2e8f0; font-size: 8pt; font-weight: 800; text-transform: uppercase; color: #0f172a; padding: 1.5mm 3mm; margin: 5mm 0 3mm; }
        .bd-grid { display: table; width: 100%; font-size: 8pt; line-height: 1.6; }
        .bd-col { display: table-cell; width: 50%; vertical-align: top; }
        .bd-catatan { border: .4mm solid #f59e0b; background: #fffbeb; border-radius: 2mm; padding: 3mm; font-size: 7pt; color: #92400e; margin-top: 5mm; }
        .bd-ttd { display: table; width: 100%; margin-top: 10mm; font-size: 7.5pt; }
        .bd-ttd-col { display: table-cell; width: 33.33%; text-align: center; vertical-align: top; }
        .bd-garis { border-bottom: .3mm solid #0f172a; width: 70%; margin: 16mm auto 2mm; }
        .bd-footer { display: table; width: 100%; border-top: .3mm solid #0f172a; margin-top: 6mm; padding-top: 2mm; font-size: 7pt; font-weight: 700; }
        .bd-footer span { display: table-cell; }
        .bd-footer span:nth-child(2) { text-align: center; }
        .bd-footer span:nth-child(3) { text-align: right; }
        @media print {
            .no-print, #tu-sidebar, header { display: none !important; }
            main { padding: 0 !important; }
            .biodata { border: none !important; padding: 0 !important; max-width: none !important; }
        }
    </style>

    <div class="biodata">
        <div class="bd-judul">{{ strtoupper(config('school.name')) }}</div>

        <div class="bd-sub">
            <div>
                <h2>Biodata Siswa</h2>
                <p>Dicetak pada: {{ $tanggalCetak }}</p>
            </div>
            <div class="bd-badge">
                <strong>{{ $lengkap ? 'LENGKAP' : 'BELUM LENGKAP' }}</strong>
                <span>Kelengkapan {{ $persentase }}%</span>
            </div>
        </div>

        <div class="bd-profil">
            <div class="bd-foto">
                <div class="bd-foto-box">
                    @if ($student->avatarUrl())
                        <img src="{{ $student->avatarUrl() }}" alt="{{ $student->nama }}">
                    @else
                        <svg class="size-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    @endif
                </div>
            </div>
            <div class="bd-identitas">
                @php
                    $identitas = [
                        'Nama Lengkap' => $student->nama,
                        'NIPD / NISN' => trim(($student->nipd ?? '-').' / '.($student->nisn ?? '-'), ' /'),
                        'Kelas / Jurusan' => ($student->kelas?->nama_kelas ?? '-').' / '.($student->kelas?->tingkat?->nama_tingkat ?? '-'),
                        'NIK / No. KK' => trim(($student->nik ?? '-').' / '.($student->no_kk ?? '-'), ' /'),
                        'Tempat, Tanggal Lahir' => trim(($student->tempat_lahir ?? '').', '.$tanggalLahir, ', '),
                        'Jenis Kelamin / Agama' => trim(($student->jenis_kelamin === 'L' ? 'Laki-laki' : ($student->jenis_kelamin === 'P' ? 'Perempuan' : '-')).' / '.($student->agama ?? '-'), ' /'),
                        'Status Anak' => $student->status_anak ? $student->status_anak.' (Anak ke-'.$student->anak_ke.')' : '-',
                        'Telepon / Email' => trim(($student->no_telepon ?? '-').' / '.($student->email ?? '-'), ' /'),
                    ];
                @endphp
                @foreach ($identitas as $label => $nilai)
                    <div class="bd-baris">
                        <span class="bd-kunci">{{ $label }}</span>
                        <span class="bd-titik">:</span>
                        <span class="bd-nilai">{{ $nilai ?: '-' }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bd-section">Alamat &amp; Tempat Tinggal</div>
        <div class="bd-grid">
            <div class="bd-baris">
                <span class="bd-kunci">Alamat</span><span class="bd-titik">:</span>
                <span class="bd-nilai">{{ trim(implode(' ', array_filter([$student->alamat, $student->rt ? 'RT '.$student->rt : null, $student->rw ? 'RW '.$student->rw : null, $student->dusun ? 'Dusun '.$student->dusun : null, $student->kelurahan, $student->kecamatan, $student->kode_pos])) ?: '-') }}</span>
            </div>
            <div class="bd-baris">
                <span class="bd-kunci">Kepemilikan Rumah</span><span class="bd-titik">:</span>
                <span class="bd-nilai">{{ $student->tinggal_dengan ?: '-' }}</span>
            </div>
            <div class="bd-baris">
                <span class="bd-kunci">Jarak / Transportasi</span><span class="bd-titik">:</span>
                <span class="bd-nilai">{{ ($student->jarak_ke_sekolah_km ? $student->jarak_ke_sekolah_km.' km' : '-').' / '.($student->alat_transportasi ?: '-') }}</span>
            </div>
            <div class="bd-baris">
                <span class="bd-kunci">Gol. Darah / TB / BB</span><span class="bd-titik">:</span>
                <span class="bd-nilai">{{ trim(implode(' / ', array_filter([$student->golongan_darah, $student->tinggi_badan_cm ? $student->tinggi_badan_cm.' cm' : null, $student->berat_badan_kg ? $student->berat_badan_kg.' kg' : null])) ?: '-') }}</span>
            </div>
        </div>

        <div class="bd-section">Sekolah Asal</div>
        <div class="bd-grid">
            <div class="bd-baris"><span class="bd-kunci">Nama / NPSN / Jenjang</span><span class="bd-titik">:</span><span class="bd-nilai">{{ trim(($student->tamatan_sd_mi ?? '-').' / '.config('school.npsn').' / SMP', ' /') }}</span></div>
            <div class="bd-baris"><span class="bd-kunci">Lulus / Ijazah / STTB</span><span class="bd-titik">:</span><span class="bd-nilai">{{ trim(($student->tanggal_lulus_sd?->format('Y') ?? '-').' / '.($student->nomor_sttb ?? '-'), ' /') }}</span></div>
            <div class="bd-baris"><span class="bd-kunci">No. Peserta Ujian</span><span class="bd-titik">:</span><span class="bd-nilai">{{ $student->no_registrasi_akta_lahir ?: '-' }}</span></div>
        </div>

        <div class="bd-section">Orang Tua &amp; Wali</div>
        <div class="bd-grid">
            <div class="bd-baris"><span class="bd-kunci">Status Orang Tua</span><span class="bd-titik">:</span><span class="bd-nilai">Lengkap (Lengkap)</span></div>
            <div class="bd-baris"><span class="bd-kunci">Ayah</span><span class="bd-titik">:</span><span class="bd-nilai">{{ trim($student->ayah_nama.' — NIK '.$student->ayah_nik.' — '.$student->ayah_pekerjaan, ' —') ?: '-' }}</span></div>
            <div class="bd-baris"><span class="bd-kunci">Ibu</span><span class="bd-titik">:</span><span class="bd-nilai">{{ trim($student->ibu_nama.' — NIK '.$student->ibu_nik.' — '.$student->ibu_pekerjaan, ' —') ?: '-' }}</span></div>
            <div class="bd-baris"><span class="bd-kunci">Wali</span><span class="bd-titik">:</span><span class="bd-nilai">{{ $student->wali_nama ?: '-' }}</span></div>
        </div>

        <div class="bd-section">Kelengkapan Dokumen</div>
        @forelse ($dokumens as $index => $dokumen)
            <div class="bd-baris" style="font-size:7.5pt; margin:1mm 0;">
                <span style="display:table-cell; width:6mm;">{{ $index + 1 }}.</span>
                <span style="display:table-cell;">{{ $dokumen->name }}@if ($dokumen->is_required) <span style="color:#dc2626;">*</span>@endif</span>
                <span style="display:table-cell; text-align:right; color:{{ in_array($dokumen->id, $sudahDiunggah) ? '#047857' : '#64748b' }};">{{ in_array($dokumen->id, $sudahDiunggah) ? 'Ada' : 'Belum Ada' }}</span>
            </div>
        @empty
            <p style="font-size:7.5pt; color:#64748b;">Belum ada daftar dokumen yang dikonfigurasi.</p>
        @endforelse

        @if (! empty($belumAda))
            <div class="bd-catatan">
                <strong>Belum lengkap ({{ $persentase }}%):</strong> {{ implode(', ', $belumAda) }} belum diunggah.
            </div>
        @endif

        <div class="bd-ttd">
            <div class="bd-ttd-col">
                <div>Siswa yang bersangkutan,</div>
                <div class="bd-garis"></div>
                <div>( {{ $student->nama }} )</div>
            </div>
            <div class="bd-ttd-col">
                <div>Cianjur, {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}</div>
                <div>Orang Tua / Wali</div>
                <div class="bd-garis"></div>
                <div>( ........................ )</div>
            </div>
            <div class="bd-ttd-col">
                <div>Mengetahui,</div>
                <div>Wali Kelas</div>
                <div class="bd-garis"></div>
                <div>( ........................ )</div>
            </div>
        </div>

        <div class="bd-footer">
            <span>( {{ $student->nama }} )</span>
            <span>( ........................ )</span>
            <span>( ........................ )</span>
        </div>
    </div>
</x-app-layout>
