<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekapitulasi Absensi — {{ $laporan['periodeLabel'] ?? '' }}</title>
<style>
    @page { size: A4 landscape; margin: 7mm 8mm 8mm 8mm; }
    * { box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }

    body {
        font-size: 7.5pt;
        color: #0f172a;
        background-color: #ffffff;
        margin: 0;
        padding: 0;
    }

    .class-sheet { page-break-after: always; width: 100%; }
    .class-sheet:last-child { page-break-after: auto; }

    .header-title { text-align: center; margin-bottom: 6px; }
    .header-title h1 { font-size: 10.5pt; font-weight: 800; text-transform: uppercase; margin: 0 0 1px 0; letter-spacing: 0.5pt; color: #000; }
    .header-title h2 { font-size: 9pt; font-weight: 700; text-transform: uppercase; margin: 0; letter-spacing: 0.3pt; color: #000; }

    .header-row { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    .header-row td { border: none; vertical-align: middle; }
    .header-logo { width: 58pt; text-align: left; }
    .header-logo img { max-height: 52pt; max-width: 52pt; }
    .header-logo-placeholder { height: 44pt; width: 44pt; border: 0.8pt dashed #94a3b8; color: #94a3b8; font-size: 7pt; font-weight: bold; text-align: center; line-height: 44pt; }

    .sub-header-table { width: 100%; border-collapse: collapse; margin: 4px 0 4px; font-size: 7.5pt; font-weight: bold; }
    .sub-header-table td { padding: 1px 0; border: none; color: #000; }
    .sub-header-left { text-align: left; width: 50%; }
    .sub-header-right { text-align: right; width: 50%; }

    table.table-absensi { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 6.8pt; }
    table.table-absensi th, table.table-absensi td { border: 0.8px solid #000; padding: 1.5px 0.5px; text-align: center; vertical-align: middle; word-wrap: break-word; overflow-wrap: anywhere; }
    table.table-absensi thead th { background-color: #e5e7eb; color: #000; font-weight: bold; font-size: 7pt; }
    .th-main { font-size: 7.2pt; }
    .th-day { font-size: 6.5pt; padding: 2px 0; font-weight: bold; width: 12pt; }

    .col-no { width: 20pt; }
    .col-nisn { width: 70pt; font-family: 'Courier New', Courier, monospace; font-size: 6pt; line-height: 1.1; word-break: break-all; }
    .nisn-top { font-weight: bold; color: #000; font-size: 6pt; }
    .nipd-bottom { color: #4b5563; font-size: 5.4pt; }
    .col-nama { width: 150pt; text-align: left !important; padding-left: 3px !important; padding-right: 2px !important; white-space: normal; overflow: visible; overflow-wrap: break-word; font-size: 6.6pt; font-weight: 600; text-transform: uppercase; }
    .col-lp { width: 18pt; font-weight: 600; }
    .col-day-cell { width: 12pt; font-size: 6.6pt; font-weight: bold; color: #000; }
    .dash { color: #9ca3af; font-weight: normal; }

    .th-tot-h { background-color: #dbeafe !important; }
    .th-tot-t { background-color: #fed7aa !important; }
    .th-tot-s { background-color: #fef08a !important; }
    .th-tot-i { background-color: #dcfce7 !important; }
    .th-tot-a { background-color: #fee2e2 !important; }
    .col-tot-h { width: 18px; background-color: #eff6ff; font-weight: bold; font-size: 6.8pt; color: #1e3a8a; }
    .col-tot-t { width: 18px; background-color: #fff7ed; font-weight: bold; font-size: 6.8pt; color: #9a3412; }
    .col-tot-s { width: 18px; background-color: #fefce8; font-weight: bold; font-size: 6.8pt; color: #854d0e; }
    .col-tot-i { width: 18px; background-color: #f0fdf4; font-weight: bold; font-size: 6.8pt; color: #166534; }
    .col-tot-a { width: 18px; background-color: #fef2f2; font-weight: bold; font-size: 6.8pt; color: #991b1b; }

    .signature-table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 7.5pt; }
    .signature-table td { border: none; padding: 0; vertical-align: top; }
    .sig-left { width: 36%; text-align: left; }
    .sig-center { width: 28%; text-align: center; }
    .sig-right { width: 36%; text-align: right; }
    .sig-box { display: inline-block; text-align: left; }
    .sig-space { height: 34px; }
    .sig-name { font-weight: bold; text-decoration: underline; }
    .sig-nip { font-size: 7pt; color: #374151; }
    .rekap-box { font-size: 6.8pt; color: #374151; line-height: 1.35; text-align: left; display: inline-block; }

    .legend-line { margin-top: 6px; font-size: 6.6pt; color: #475569; }

    @media print {
        body { background: #fff !important; }
    }
</style>
</head>
<body>

@php
    $profil = $laporan['profil'] ?? null;
    $namaSekolah = (string) config('school.name');
    $alamatSekolah = (string) config('school.address');
    $npsn = (string) config('school.npsn');
    $tahunPembelajaran = $laporan['tahunAjaran']?->tahun_ajaran
        ?? $laporan['tahunAjaran']?->nama
        ?? '-';
    $periodeLabel = $laporan['periodeLabel'] ?? '';
    $semesterLabel = $laporan['semesterLabel'] ?? '-';
    $tglCetak = \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y');
    $namaKs = $profil?->principal_name ?? '........................';
    $nipKs = $profil?->principal_title ?? '........................';
@endphp

@forelse($laporan['reports'] ?? [] as $report)
    <div class="class-sheet">
        <table class="header-row">
            <tr>
                <td class="header-logo">
                    <div class="header-logo-placeholder">LOGO</div>
                </td>
                <td class="header-title">
                    <h1>Daftar Hadir &amp; Rekapitulasi Absensi Siswa</h1>
                    <h2>{{ strtoupper($namaSekolah) }} &mdash; TAHUN PELAJARAN {{ strtoupper($tahunPembelajaran) }}</h2>
                </td>
                <td class="header-logo"></td>
            </tr>
        </table>

        <table class="sub-header-table">
            <tr>
                <td class="sub-header-left">
                    Nama Rombel: {{ optional($report['kelas'])->nama_kelas ?? '-' }}
                </td>
                <td class="sub-header-right">
                    Periode: <strong>{{ $periodeLabel }}</strong> &nbsp;|&nbsp; Semester: {{ $semesterLabel }}
                </td>
            </tr>
            <tr>
                <td class="sub-header-left">NPSN: {{ $npsn }} &nbsp;|&nbsp; {{ $alamatSekolah }}</td>
                <td class="sub-header-right">Jumlah Siswa: {{ $report['summary']['total_siswa'] ?? 0 }}</td>
            </tr>
        </table>

        <table class="table-absensi">
            <thead>
                <tr>
                    <th rowspan="2" class="col-no th-main">No</th>
                    <th rowspan="2" class="col-nisn th-main">NISN / NIPD</th>
                    <th rowspan="2" class="col-nama th-main">Nama Siswa</th>
                    <th rowspan="2" class="col-lp th-main">L/P</th>
                    <th colspan="{{ $report['daysInMonth'] }}" class="th-main">Bulan {{ $report['bulanLabel'] }}</th>
                    <th colspan="5" class="th-main">Total</th>
                </tr>
                <tr>
                    @foreach($report['dayColumns'] as $col)
                        <th class="th-day">{{ $col['day'] }}</th>
                    @endforeach
                    <th class="th-day th-tot-h">H</th>
                    <th class="th-day th-tot-t">T</th>
                    <th class="th-day th-tot-s">S</th>
                    <th class="th-day th-tot-i">I</th>
                    <th class="th-day th-tot-a">A</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['rows'] as $row)
                    <tr>
                        <td class="col-no">{{ $row['no'] }}</td>
                        <td class="col-nisn">
                            <div class="nisn-top">{{ $row['kode'] ?: '-' }}</div>
                            <div class="nipd-bottom">{{ $row['kode2'] ?: '-' }}</div>
                        </td>
                        <td class="col-nama" title="{{ $row['nama'] }}">{{ $row['nama'] }}</td>
                        <td class="col-lp">{{ $row['jk'] ?: '-' }}</td>
                        @foreach($report['dayColumns'] as $col)
                            @php $cell = $row['statuses'][$col['day']] ?? ['code' => null]; @endphp
                            <td class="col-day-cell">{{ $cell['code'] ?? '' }}</td>
                        @endforeach
                        <td class="col-tot-h">{{ $row['counts']['H'] > 0 ? $row['counts']['H'] : '-' }}</td>
                        <td class="col-tot-t">{{ $row['counts']['T'] > 0 ? $row['counts']['T'] : '-' }}</td>
                        <td class="col-tot-s">{{ $row['counts']['S'] > 0 ? $row['counts']['S'] : '-' }}</td>
                        <td class="col-tot-i">{{ $row['counts']['I'] > 0 ? $row['counts']['I'] : '-' }}</td>
                        <td class="col-tot-a">{{ $row['counts']['A'] > 0 ? $row['counts']['A'] : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + $report['daysInMonth'] + 5 }}" style="padding:12px; text-align:center; color:#64748b;">
                            Belum ada siswa terdaftar di rombel ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="legend-line">
            Keterangan: H = Hadir &nbsp;|&nbsp; T = Terlambat &nbsp;|&nbsp; S = Sakit &nbsp;|&nbsp; I = Izin &nbsp;|&nbsp; A = Alpa &nbsp;·&nbsp; Kolom kosong = tidak ada catatan absensi.
        </div>

        @php
            $s = $report['summary'];
        @endphp
        <table class="signature-table">
            <tr>
                <td class="sig-left">
                    <div class="sig-box">
                        <div>Mengetahui,</div>
                        <div>Kepala Sekolah {{ $namaSekolah }}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $namaKs }}</div>
                        <div class="sig-nip">{{ $nipKs }}</div>
                    </div>
                </td>
                <td class="sig-center">
                    <div class="rekap-box">
                        <strong>Rekapitulasi:</strong><br>
                        L: {{ $s['total_l'] ?? 0 }} &nbsp;|&nbsp; P: {{ $s['total_p'] ?? 0 }} &nbsp;|&nbsp; Jml: {{ $s['total_siswa'] ?? 0 }}<br>
                        Total H: {{ $s['H'] ?? 0 }} | T: {{ $s['T'] ?? 0 }} | S: {{ $s['S'] ?? 0 }} | I: {{ $s['I'] ?? 0 }} | A: {{ $s['A'] ?? 0 }}
                    </div>
                </td>
                <td class="sig-right">
                    <div class="sig-box">
                        <div>Dicetak pada: {{ $tglCetak }}</div>
                        <div>Wali Kelas {{ optional($report['kelas'])->nama_kelas ?? '' }}</div>
                        <div class="sig-space"></div>
                        <div class="sig-name">{{ $report['waliKelas']?->name ?? '........................' }}</div>
                        <div class="sig-nip">NIP. ........................</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
@empty
    <div class="class-sheet">
        <table class="header-row">
            <tr>
                <td class="header-logo"><div class="header-logo-placeholder">LOGO</div></td>
                <td class="header-title">
                    <h1>Rekapitulasi Absensi Siswa</h1>
                    <h2>{{ strtoupper($namaSekolah) }} &mdash; TAHUN PELAJARAN {{ strtoupper($tahunPembelajaran) }}</h2>
                </td>
                <td class="header-logo"></td>
            </tr>
        </table>
        <p style="text-align:center; padding:40px 0; color:#64748b;">Tidak ada rombel yang sesuai dengan filter yang dipilih.</p>
    </div>
@endforelse

</body>
</html>
