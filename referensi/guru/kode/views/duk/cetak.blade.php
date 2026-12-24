<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Urut Kepangkatan (DUK) - {{ $profilSekolah->nama_sekolah ?? config('app.name') }}</title>
    <style>
        @page {
            size: landscape;
            margin: 12mm 10mm;
        }
        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            font-size: 10pt;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
            line-height: 1.25;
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
            width: 70px;
            text-align: center;
            vertical-align: middle;
        }
        .kop-logo img {
            max-width: 65px;
            max-height: 65px;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-text .instansi {
            font-size: 11pt;
            text-transform: uppercase;
            font-weight: bold;
            margin: 0;
        }
        .kop-text .sekolah {
            font-size: 14pt;
            font-weight: 800;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .kop-text .alamat {
            font-size: 9pt;
            font-weight: normal;
            margin: 0;
            color: #374151;
        }
        .judul-duk {
            text-align: center;
            margin: 14px 0 16px 0;
        }
        .judul-duk h2 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 4px 0;
        }
        .judul-duk p {
            font-size: 9pt;
            margin: 0;
        }
        .table-duk {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .table-duk th, .table-duk td {
            border: 1px solid #1f2937;
            padding: 4px 5px;
            vertical-align: middle;
        }
        .table-duk th {
            background-color: #f3f4f6;
            text-align: center;
            font-weight: bold;
            font-size: 8pt;
            text-transform: uppercase;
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
        <span>Pratinjau Cetak: Daftar Urut Kepangkatan (DUK) Standar Kedinasan (Landscape)</span>
        <div>
            <button class="btn-print" onclick="window.print()">Cetak Dokumen (Ctrl+P)</button>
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

        {{-- Judul Laporan Kedinasan --}}
        <div class="judul-duk">
            <h2>DAFTAR URUT KEPANGKATAN (DUK) PEGAWAI & GURU</h2>
            <p>Keadaan per: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
        </div>

        {{-- Tabel DUK Standar Nasional --}}
        <table class="table-duk">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 25px;">No</th>
                    <th rowspan="2">Nama Pegawai & Gelar<br>NIP / NUPTK / NIPY</th>
                    <th colspan="2">Pangkat / Golongan</th>
                    <th colspan="2">Jabatan Kedinasan</th>
                    <th colspan="2">Masa Kerja</th>
                    <th colspan="3">Pendidikan Formal Terakhir</th>
                    <th colspan="2">Kelahiran</th>
                    <th rowspan="2" style="width: 60px;">Ket / Status</th>
                </tr>
                <tr>
                    <th>Gol. Ruang</th>
                    <th>TMT</th>
                    <th>Nama Jabatan</th>
                    <th>TMT</th>
                    <th style="width: 25px;">Th</th>
                    <th style="width: 25px;">Bl</th>
                    <th>Jenjang</th>
                    <th>Jurusan / Institusi</th>
                    <th style="width: 35px;">Lulus</th>
                    <th>Tempat / Tgl</th>
                    <th style="width: 30px;">Usia</th>
                </tr>
                <tr style="background-color: #fafafa; font-size: 7pt; color: #6b7280;">
                    <th style="font-weight: normal;">1</th>
                    <th style="font-weight: normal;">2</th>
                    <th style="font-weight: normal;">3</th>
                    <th style="font-weight: normal;">4</th>
                    <th style="font-weight: normal;">5</th>
                    <th style="font-weight: normal;">6</th>
                    <th style="font-weight: normal;">7</th>
                    <th style="font-weight: normal;">8</th>
                    <th style="font-weight: normal;">9</th>
                    <th style="font-weight: normal;">10</th>
                    <th style="font-weight: normal;">11</th>
                    <th style="font-weight: normal;">12</th>
                    <th style="font-weight: normal;">13</th>
                    <th style="font-weight: normal;">14</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pegawais as $idx => $p)
                    <tr>
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td>
                            <span class="font-bold">{{ $p->nama_gelar }}</span><br>
                            <span class="font-mono" style="font-size: 8pt; color: #374151;">
                                {{ $p->nip ? 'NIP. ' . $p->nip : ($p->nuptk ? 'NUPTK. ' . $p->nuptk : ($p->nip_yayasan ? 'NIPY. ' . $p->nip_yayasan : '-')) }}
                            </span>
                        </td>
                        <td class="text-center font-bold">
                            {{ $p->pangkat_golongan ?: '-' }}
                        </td>
                        <td class="text-center">
                            {{ $p->tmt_golongan ? $p->tmt_golongan->format('d/m/Y') : '-' }}
                        </td>
                        <td>
                            {{ $p->jabatan ?: '-' }}
                        </td>
                        <td class="text-center">
                            {{ $p->tmt_jabatan ? $p->tmt_jabatan->format('d/m/Y') : ($p->tmt_kerja ? $p->tmt_kerja->format('d/m/Y') : '-') }}
                        </td>
                        <td class="text-center">{{ $p->masa_kerja_tahun ?? 0 }}</td>
                        <td class="text-center">{{ $p->masa_kerja_bulan ?? 0 }}</td>
                        <td class="text-center font-bold">{{ $p->pendidikan_terakhir ?: '-' }}</td>
                        <td>
                            {{ $p->jurusan_prodi ?: ($p->nama_institusi ?: '-') }}
                        </td>
                        <td class="text-center">{{ $p->tahun_lulus ?: '-' }}</td>
                        <td>
                            {{ $p->tempat_lahir ?: '-' }},<br>
                            {{ $p->tanggal_lahir ? $p->tanggal_lahir->format('d/m/Y') : '-' }}
                        </td>
                        <td class="text-center">
                            {{ $p->tanggal_lahir ? $p->tanggal_lahir->age : '-' }}
                        </td>
                        <td class="text-center" style="font-size: 7.5pt;">
                            {{ $p->status_kepegawaian }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="14" class="text-center" style="padding: 15px;">
                            Tidak ada data pegawai yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Titimangsa & Tanda Tangan Kedinasan --}}
        <div class="ttd-wrapper">
            <table class="ttd-table">
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="width: 40%; text-align: center;">
                        <div>{{ $profilSekolah->kabupaten ?? 'Kabupaten' }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</div>
                        <div style="font-weight: bold; margin-top: 3px;">Kepala {{ $profilSekolah->nama_sekolah ?? 'Sekolah' }}</div>
                        <div style="height: 65px;"></div>
                        <div style="font-weight: bold; text-decoration: underline;">
                            {{ $kepalaSekolah ? $kepalaSekolah->nama_gelar : '_________________________' }}
                        </div>
                        <div style="font-size: 8pt; margin-top: 2px;">
                            {{ $kepalaSekolah && $kepalaSekolah->nip ? 'NIP. ' . $kepalaSekolah->nip : 'NIP. .............................' }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
