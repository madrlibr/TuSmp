<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Akun Siswa — {{ config('school.name') }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background: #f8fafc;
            color: #0f172a;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
        .toolbar-info { font-size: 11px; color: #475569; }
        .toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary { background: #1e40af; color: #ffffff; border: 1px solid #1e40af; }
        .btn-secondary { background: #ffffff; color: #334155; border: 1px solid #cbd5e1; }
        .sheet {
            max-width: 190mm;
            margin: 16px auto 32px;
            padding: 10mm;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }
        .sheet-header {
            text-align: center;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 2px solid #0f172a;
        }
        .sheet-header .sekolah { font-size: 13pt; font-weight: 800; text-transform: uppercase; letter-spacing: .3pt; }
        .sheet-header .alamat { margin-top: 2px; font-size: 8.5pt; color: #475569; }
        .sheet-header .judul { margin-top: 8px; font-size: 11pt; font-weight: 700; text-transform: uppercase; letter-spacing: .5pt; }
        .sheet-header .filter { margin-top: 2px; font-size: 8.5pt; color: #475569; }
        .slip-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .slip-grid.single {
            grid-template-columns: minmax(0, 360px);
            justify-content: center;
        }
        .slip {
            border: 1px dashed #94a3b8;
            border-radius: 8px;
            padding: 10px 12px;
            background: #ffffff;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .slip .sekolah-kecil { font-size: 7.5pt; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .3pt; }
        .slip .label-kartu { margin-top: 1px; font-size: 7pt; color: #64748b; text-transform: uppercase; letter-spacing: .4pt; }
        .slip .nama-siswa { margin-top: 6px; font-size: 11pt; font-weight: 800; color: #0f172a; text-transform: uppercase; }
        .slip .meta-siswa { margin-top: 2px; font-size: 8pt; color: #475569; }
        .kredensial {
            width: 100%;
            margin-top: 8px;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .kredensial td { padding: 3px 0; vertical-align: top; border-top: 1px solid #e2e8f0; }
        .kredensial td:first-child { width: 68px; color: #64748b; font-weight: 600; }
        .kredensial .nilai { font-family: 'Courier New', Courier, monospace; font-size: 9pt; font-weight: 700; color: #0f172a; word-break: break-all; }
        .slip .catatan { margin-top: 7px; font-size: 7pt; color: #64748b; line-height: 1.4; }
        .empty { padding: 24px; text-align: center; color: #64748b; font-size: 10pt; }
        @media print {
            body { background: #ffffff; }
            .no-print { display: none !important; }
            .sheet { max-width: none; margin: 0; padding: 0; border: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-info">
            <strong>Pratinjau Cetak Kartu Login Siswa</strong> · {{ $filterLabel }} · {{ count($accountRows) }} siswa
        </div>
        <div class="toolbar-actions">
            <a href="{{ $backUrl }}" class="btn btn-secondary">Kembali ke Daftar Akun</a>
            @if (! empty($pdfUrl))
                <a href="{{ $pdfUrl }}" class="btn btn-secondary">Unduh PDF</a>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-primary">Cetak</button>
        </div>
    </div>

    <main class="sheet">
        <header class="sheet-header">
            <div class="sekolah">{{ config('school.name') }}</div>
            <div class="alamat">{{ config('school.address') }} · NPSN {{ config('school.npsn') }}</div>
            <div class="judul">Kartu Login Siswa</div>
            <div class="filter">{{ $filterLabel }}</div>
        </header>

        @if (count($accountRows) > 0)
            <div class="slip-grid {{ count($accountRows) === 1 ? 'single' : '' }}">
                @foreach ($accountRows as $row)
                    <article class="slip">
                        <div class="sekolah-kecil">{{ config('school.name') }}</div>
                        <div class="label-kartu">Kartu Login Siswa</div>
                        <div class="nama-siswa">{{ $row['nama'] }}</div>
                        <div class="meta-siswa">NISN: {{ $row['nisn'] }} · Kelas: {{ $row['kelas'] }} ({{ $row['tingkat'] }})</div>
                        <table class="kredensial">
                            <tr>
                                <td>Username</td>
                                <td class="nilai">{{ $row['username'] }}</td>
                            </tr>
                            <tr>
                                <td>Password</td>
                                <td class="nilai">{{ $row['password'] !== '' ? $row['password'] : 'Perlu diatur' }}</td>
                            </tr>
                        </table>
                        <div class="catatan">Simpan kartu ini baik-baik dan jangan bagikan password kepada orang lain.</div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="empty">Tidak ada data siswa yang sesuai dengan filter.</div>
        @endif
    </main>
</body>
</html>
