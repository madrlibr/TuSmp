<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Induk Pegawai - {{ $guru->nama_lengkap }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }
        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }
        .container {
            width: 100%;
        }
        .kop-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-logo {
            width: 65px;
            text-align: center;
            vertical-align: middle;
        }
        .kop-logo img {
            max-width: 60px;
            max-height: 60px;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-text .instansi {
            font-size: 10pt;
            text-transform: uppercase;
            font-weight: bold;
            margin: 0;
        }
        .kop-text .sekolah {
            font-size: 13pt;
            font-weight: 800;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .kop-text .alamat {
            font-size: 8.5pt;
            font-weight: normal;
            margin: 0;
            color: #374151;
        }
        .judul-dokumen {
            text-align: center;
            margin: 10px 0 14px 0;
        }
        .judul-dokumen h2 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 2px 0;
        }
        .judul-dokumen p {
            font-size: 9pt;
            color: #4b5563;
            margin: 0;
        }
        .section-header {
            background-color: #f3f4f6;
            border-left: 4px solid #1f2937;
            padding: 4px 8px;
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 14px;
            margin-bottom: 6px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .data-table td {
            padding: 3px 6px;
            vertical-align: top;
            font-size: 9pt;
        }
        .data-table .label {
            width: 25%;
            color: #4b5563;
            font-weight: 500;
        }
        .data-table .sep {
            width: 2%;
            text-align: center;
        }
        .data-table .val {
            width: 73%;
            font-weight: 600;
            color: #111827;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-top: 4px;
            margin-bottom: 8px;
        }
        .grid-table th, .grid-table td {
            border: 1px solid #374151;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .grid-table th {
            background-color: #e5e7eb;
            text-align: center;
            font-weight: bold;
            font-size: 8pt;
            text-transform: uppercase;
        }
        .foto-box {
            width: 110px;
            height: 140px;
            border: 1px solid #9ca3af;
            text-align: center;
            vertical-align: middle;
            background-color: #f9fafb;
            padding: 3px;
        }
        .foto-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: "Courier New", Courier, monospace; }
        .font-bold { font-weight: bold; }

        .ttd-wrapper {
            margin-top: 25px;
            width: 100%;
            page-break-inside: avoid;
        }
        .ttd-table {
            width: 100%;
            border: none;
        }
        .ttd-table td {
            border: none;
            vertical-align: top;
            font-size: 9pt;
        }

        .no-print {
            background: #1e293b;
            color: #ffffff;
            padding: 10px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 9pt;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .btn-print {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 9pt;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <span>Pratinjau Cetak: Buku Induk Pegawai - {{ $guru->nama_lengkap }}</span>
        <div>
            <button class="btn-print" onclick="window.print()">Cetak Buku Induk (Ctrl+P)</button>
        </div>
    </div>

    <div class="container">
        {{-- Kop Surat Resmi --}}
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if($profilSekolah && $profilSekolah->logo_url)
                        <img src="{{ $profilSekolah->logo_url }}" alt="Logo">
                    @endif
                </td>
                <td class="kop-text">
                    <div class="instansi">Pemerintah Provinsi / Yayasan Pendidikan</div>
                    <div class="sekolah">{{ $profilSekolah->nama_sekolah ?? 'SEKOLAH MENENGAH KEJURUAN' }}</div>
                    <div class="alamat">
                        {{ $profilSekolah->alamat ?? 'Alamat Sekolah Belum Diisi' }}
                        @if($profilSekolah && $profilSekolah->telepon) | Telp: {{ $profilSekolah->telepon }} @endif
                        @if($profilSekolah && $profilSekolah->email) | Email: {{ $profilSekolah->email }} @endif
                    </div>
                </td>
            </tr>
        </table>

        {{-- Judul Dokumen --}}
        <div class="judul-dokumen">
            <h2>BUKU INDUK PEGAWAI / GURU</h2>
            <p>Nomor Registrasi: {{ $guru->nip ?: ($guru->nuptk ?: ($guru->nip_yayasan ?: 'PEG-' . str_pad($guru->id, 4, '0', STR_PAD_LEFT))) }}</p>
        </div>

        {{-- Header Data & Pasfoto --}}
        <table style="width: 100%; margin-bottom: 8px;">
            <tr>
                <td style="vertical-align: top; width: 75%;">
                    <table class="data-table">
                        <tr>
                            <td class="label">Nama Lengkap & Gelar</td>
                            <td class="sep">:</td>
                            <td class="val" style="font-size: 10pt;">{{ $guru->nama_gelar }}</td>
                        </tr>
                        <tr>
                            <td class="label">NIP / NUPTK</td>
                            <td class="sep">:</td>
                            <td class="val font-mono">{{ $guru->nip ? $guru->nip . ' (NIP)' : ($guru->nuptk ? $guru->nuptk . ' (NUPTK)' : ($guru->nip_yayasan ? $guru->nip_yayasan . ' (NIP Yayasan)' : '-')) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Status Kepegawaian</td>
                            <td class="sep">:</td>
                            <td class="val">{{ $guru->status_kepegawaian }}</td>
                        </tr>
                        <tr>
                            <td class="label">Pangkat / Golongan Ruang</td>
                            <td class="sep">:</td>
                            <td class="val">{{ $guru->pangkat_golongan ?: '-' }} {{ $guru->tmt_golongan ? '(TMT: ' . $guru->tmt_golongan->format('d/m/Y') . ')' : '' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Jabatan Kedinasan</td>
                            <td class="sep">:</td>
                            <td class="val">{{ $guru->jabatan }}</td>
                        </tr>
                        <tr>
                            <td class="label">Lokasi Berkas Fisik</td>
                            <td class="sep">:</td>
                            <td class="val" style="color: #1e40af;">{{ $guru->lokasi_arsip_fisik ?: 'Belum diarsipkan secara fisik' }}</td>
                        </tr>
                    </table>
                </td>
                <td style="vertical-align: top; width: 25%; text-align: right;">
                    <div class="foto-box" style="margin-left: auto;">
                        @if($guru->foto_url)
                            <img src="{{ $guru->foto_url }}" alt="Pasfoto">
                        @else
                            <div style="padding-top: 45px; font-size: 8pt; color: #9ca3af;">
                                PASFOTO<br>3 x 4
                            </div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        {{-- BAGIAN I: DATA IDENTITAS DIRI --}}
        <div class="section-header">I. IDENTITAS PRIBADI & KEPENDUDUKAN</div>
        <table class="data-table">
            <tr>
                <td class="label">Nomor Induk Kependudukan (NIK)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->nik ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Kartu Keluarga (KK)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->nomor_kk ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Tempat, Tanggal Lahir (Usia)</td>
                <td class="sep">:</td>
                <td class="val">
                    {{ $guru->tempat_lahir ?: '-' }}, {{ $guru->tanggal_lahir ? $guru->tanggal_lahir->translatedFormat('d F Y') : '-' }} 
                    ({{ $guru->tanggal_lahir ? $guru->tanggal_lahir->age . ' Tahun' : '-' }})
                </td>
            </tr>
            <tr>
                <td class="label">Jenis Kelamin / Agama</td>
                <td class="sep">:</td>
                <td class="val">
                    {{ $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} / {{ $guru->agama->nama ?? '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Status Perkawinan</td>
                <td class="sep">:</td>
                <td class="val">{{ $guru->status_perkawinan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Telepon / Email</td>
                <td class="sep">:</td>
                <td class="val">{{ $guru->telepon ?: '-' }} / {{ $guru->email ?: ($guru->user->email ?? '-') }}</td>
            </tr>
            <tr>
                <td class="label">Alamat Lengkap Domisili</td>
                <td class="sep">:</td>
                <td class="val">
                    {{ $guru->alamat ?: '-' }}
                    @if($guru->rt || $guru->rw) RT {{ $guru->rt ?? '0' }}/RW {{ $guru->rw ?? '0' }} @endif
                    @if($guru->desa) Kel/Desa {{ $guru->desa }}, @endif
                    @if($guru->kecamatan) Kec. {{ $guru->kecamatan }}, @endif
                    @if($guru->kabupaten) {{ $guru->kabupaten }}, @endif
                    @if($guru->provinsi) Prov. {{ $guru->provinsi }} @endif
                    @if($guru->kode_pos) ({{ $guru->kode_pos }}) @endif
                </td>
            </tr>
        </table>

        {{-- BAGIAN II: DATA KEPEGAWAIAN, KEPANGKATAN & IDENTITAS KEDINASAN --}}
        <div class="section-header">II. DATA KEPEGAWAIAN & IDENTITAS KEDINASAN</div>
        <table class="data-table">
            <tr>
                <td class="label">Nomor & Tanggal SK Pengangkatan</td>
                <td class="sep">:</td>
                <td class="val">{{ $guru->no_sk_pengangkatan ?: '-' }} {{ $guru->tanggal_sk ? '(Tgl: ' . $guru->tanggal_sk->translatedFormat('d F Y') . ')' : '' }}</td>
            </tr>
            <tr>
                <td class="label">TMT Bekerja / TMT Jabatan</td>
                <td class="sep">:</td>
                <td class="val">
                    {{ $guru->tmt_kerja ? $guru->tmt_kerja->translatedFormat('d F Y') : '-' }} /
                    {{ $guru->tmt_jabatan ? $guru->tmt_jabatan->translatedFormat('d F Y') : '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Total Masa Kerja Kedinasan</td>
                <td class="sep">:</td>
                <td class="val">{{ $guru->masa_kerja_tahun ?? 0 }} Tahun {{ $guru->masa_kerja_bulan ?? 0 }} Bulan</td>
            </tr>
            <tr>
                <td class="label">Kartu Pegawai (Karpeg)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->karpeg ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Kartu Istri / Suami (Karis/Karsu)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->karis_karsu ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Kartu Taspen</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->nomor_taspen ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor BPJS (Kesehatan / Ketenagakerjaan)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->nomor_bpjs ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Sertifikat Pendidik (Serdik)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->nomor_serdik ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Pokok Wajib Pajak (NPWP)</td>
                <td class="sep">:</td>
                <td class="val font-mono">{{ $guru->nomor_npwp ?: '-' }}</td>
            </tr>
        </table>

        {{-- BAGIAN III: SUSUNAN KELUARGA --}}
        <div class="section-header">III. SUSUNAN ANGGOTA KELUARGA</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th>Nama Anggota Keluarga</th>
                    <th style="width: 90px;">Hubungan</th>
                    <th style="width: 110px;">NIK</th>
                    <th>Tempat, Tgl Lahir</th>
                    <th style="width: 90px;">Pekerjaan</th>
                    <th style="width: 70px;">Tunjangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($guru->keluargas as $idx => $kel)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="font-bold">{{ $kel->nama }}</td>
                        <td class="text-center">{{ ucwords(str_replace('_', ' ', $kel->hubungan)) }}</td>
                        <td class="font-mono text-center">{{ $kel->nik ?: '-' }}</td>
                        <td>
                            {{ $kel->tempat_lahir ?: '-' }}, {{ $kel->tanggal_lahir ? $kel->tanggal_lahir->format('d/m/Y') : '-' }}
                            @if($kel->usia) ({{ $kel->usia }} thn) @endif
                        </td>
                        <td>{{ $kel->pekerjaan ?: '-' }}</td>
                        <td class="text-center font-bold">
                            {{ $kel->dapat_tunjangan ? 'Dapat' : 'Tidak' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="color: #6b7280; padding: 6px;">
                            Belum ada data anggota keluarga yang dicatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- BAGIAN IV: RIWAYAT PENDIDIKAN FORMAL --}}
        <div class="section-header">IV. RIWAYAT PENDIDIKAN FORMAL</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th style="width: 70px;">Jenjang</th>
                    <th>Nama Institusi / Sekolah / Universitas</th>
                    <th>Jurusan / Prodi</th>
                    <th style="width: 70px;">Tahun</th>
                    <th>Nomor Ijazah</th>
                </tr>
            </thead>
            <tbody>
                @forelse($guru->riwayatPendidikans as $idx => $pend)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold">{{ $pend->jenjang }}</td>
                        <td>{{ $pend->nama_institusi }}</td>
                        <td>{{ $pend->jurusan_prodi ?: '-' }} {{ $pend->gelar ? '(' . $pend->gelar . ')' : '' }}</td>
                        <td class="text-center">{{ $pend->tahun_masuk ? $pend->tahun_masuk . ' - ' : '' }}{{ $pend->tahun_lulus ?: '-' }}</td>
                        <td class="font-mono">{{ $pend->nomor_ijazah ?: '-' }}</td>
                    </tr>
                @empty
                    {{-- Tampilkan dari data profil utama jika tabel relasi kosong --}}
                    <tr>
                        <td class="text-center">1</td>
                        <td class="text-center font-bold">{{ $guru->pendidikan_terakhir ?: '-' }}</td>
                        <td>{{ $guru->nama_institusi ?: '-' }}</td>
                        <td>{{ $guru->jurusan_prodi ?: '-' }} {{ $guru->gelar ? '(' . $guru->gelar . ')' : '' }}</td>
                        <td class="text-center">{{ $guru->tahun_lulus ?: '-' }}</td>
                        <td class="font-mono">-</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- BAGIAN V: RIWAYAT KEPANGKATAN & JABATAN --}}
        <div class="section-header">V. RIWAYAT KEPANGKATAN & JABATAN</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th style="width: 60px;">Jenis</th>
                    <th>Nama Pangkat / Jabatan</th>
                    <th style="width: 80px;">Gol. Ruang</th>
                    <th style="width: 75px;">TMT</th>
                    <th>Nomor & Tanggal SK</th>
                    <th>Pejabat Penetap</th>
                </tr>
            </thead>
            <tbody>
                @forelse($guru->riwayatJabatans as $idx => $jab)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold">{{ strtoupper($jab->jenis) }}</td>
                        <td>{{ $jab->nama_jabatan_pangkat }}</td>
                        <td class="text-center font-bold">{{ $jab->golongan_ruang ?: '-' }}</td>
                        <td class="text-center">{{ $jab->tmt ? $jab->tmt->format('d/m/Y') : '-' }}</td>
                        <td>{{ $jab->no_sk ?: '-' }} {{ $jab->tanggal_sk ? '(' . $jab->tanggal_sk->format('d/m/Y') . ')' : '' }}</td>
                        <td>{{ $jab->pejabat_penetap ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-center">1</td>
                        <td class="text-center font-bold">AWAL</td>
                        <td>{{ $guru->jabatan }}</td>
                        <td class="text-center font-bold">{{ $guru->pangkat_golongan ?: '-' }}</td>
                        <td class="text-center">{{ $guru->tmt_kerja ? $guru->tmt_kerja->format('d/m/Y') : '-' }}</td>
                        <td>{{ $guru->no_sk_pengangkatan ?: '-' }} {{ $guru->tanggal_sk ? '(' . $guru->tanggal_sk->format('d/m/Y') . ')' : '' }}</td>
                        <td>Pimpinan Lembaga</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- BAGIAN VI: BERKAS & FILE PERORANGAN (ARSIP DIGITAL & FISIK) --}}
        <div class="section-header">VI. INVENTARIS ARSIP & BERKAS DIGITAL PEGAWAI</div>
        <table class="grid-table">
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th style="width: 140px;">Kategori Dokumen</th>
                    <th>Nama Berkas / Dokumen</th>
                    <th>Nomor Dokumen</th>
                    <th style="width: 75px;">Tgl Terbit</th>
                    <th style="width: 70px;">Status Digital</th>
                    <th style="width: 110px;">Lokasi Fisik</th>
                </tr>
            </thead>
            <tbody>
                @forelse($guru->dokumens as $idx => $dok)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="font-bold">{{ $dok->kategori_label }}</td>
                        <td>{{ $dok->nama_dokumen }}</td>
                        <td class="font-mono">{{ $dok->nomor_dokumen ?: '-' }}</td>
                        <td class="text-center">{{ $dok->tanggal_terbit ? $dok->tanggal_terbit->format('d/m/Y') : '-' }}</td>
                        <td class="text-center font-bold" style="color: #065f46;">Terunggah</td>
                        <td>{{ $dok->lokasi_fisik ?: ($guru->lokasi_arsip_fisik ?: '-') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="color: #6b7280; padding: 6px;">
                            Belum ada berkas digital yang diunggah ke lemari perorangan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Titimangsa & Tanda Tangan --}}
        <div class="ttd-wrapper">
            <table class="ttd-table">
                <tr>
                    <td style="width: 50%; text-align: center;">
                        <br>
                        <div>Pegawai yang Bersangkutan,</div>
                        <div style="height: 60px;"></div>
                        <div style="font-weight: bold; text-decoration: underline;">
                            {{ $guru->nama_gelar }}
                        </div>
                        <div style="font-size: 8.5pt;">
                            {{ $guru->nip ? 'NIP. ' . $guru->nip : ($guru->nuptk ? 'NUPTK. ' . $guru->nuptk : ($guru->nip_yayasan ? 'NIPY. ' . $guru->nip_yayasan : 'NIK. ' . ($guru->nik ?? '-'))) }}
                        </div>
                    </td>
                    <td style="width: 50%; text-align: center;">
                        <div>{{ $profilSekolah->kabupaten ?? 'Kabupaten' }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</div>
                        <div style="font-weight: bold;">Kepala {{ $profilSekolah->nama_sekolah ?? 'Sekolah' }}</div>
                        <div style="height: 60px;"></div>
                        <div style="font-weight: bold; text-decoration: underline;">
                            {{ $kepalaSekolah ? $kepalaSekolah->nama_gelar : '_________________________' }}
                        </div>
                        <div style="font-size: 8.5pt;">
                            {{ $kepalaSekolah && $kepalaSekolah->nip ? 'NIP. ' . $kepalaSekolah->nip : 'NIP. .............................' }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
