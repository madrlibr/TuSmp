<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Survey Kelas {{ $kelas->nama_kelas }} - {{ $periodeLabel }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 12px;
        }
        .header {
            border-bottom: 2px solid #1e40af;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .school-name {
            font-size: 15px;
            font-weight: bold;
            color: #1e40af;
            margin: 0 0 2px 0;
        }
        .report-title {
            font-size: 12px;
            font-weight: bold;
            margin: 4px 0 2px 0;
        }
        .meta {
            font-size: 9px;
            color: #475569;
            margin: 2px 0 0 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
        }
        th {
            background-color: #eff6ff;
            color: #1e3a8a;
            font-weight: bold;
            text-align: center;
            font-size: 9px;
        }
        td.text-left { text-align: left; }
        td.text-center { text-align: center; }
        .uppercase { text-transform: uppercase; }
        .status-done {
            color: #047857;
            font-weight: bold;
        }
        .status-pending {
            color: #b91c1c;
            font-weight: bold;
        }
        .footer {
            margin-top: 14px;
            font-size: 8.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="school-name">{{ $profilSekolah?->name ?? 'SMPN 3 Cipatat' }}</p>
        <p class="report-title">Laporan Hasil Survey Siswa — Kelas {{ $kelas->nama_kelas }}</p>
        <p class="meta">
            Periode : {{ $periodeLabel }}
            @if ($selectedSurvey)
                &nbsp;|&nbsp; Survey : {{ $selectedSurvey->judul }}
            @else
                &nbsp;|&nbsp; Survey : Semua Survey
            @endif
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Nama Siswa</th>
                <th style="width: 110px;">Status Pengerjaan</th>
                <th style="width: 90px;">Jumlah Hari Mengisi</th>
                <th style="width: 85px;">Total Nilai Diperoleh</th>
                <th style="width: 85px;">Persentase Nilai (%)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($studentRows as $row)
                <tr>
                    <td class="text-center {{ $row['sudah_mengerjakan'] ? '' : 'status-pending' }}">{{ $loop->iteration }}</td>
                    <td class="text-left uppercase">{{ $row['student']->nama }}</td>
                    <td class="text-center {{ $row['sudah_mengerjakan'] ? 'status-done' : 'status-pending' }}">
                        {{ $row['sudah_mengerjakan'] ? 'Sudah Mengerjakan' : 'Belum Mengerjakan' }}
                    </td>
                    <td class="text-center">{{ $row['jumlah_hari'] }} Hari</td>
                    <td class="text-center {{ $row['total_nilai'] === 0 ? 'status-pending' : '' }}">{{ $row['total_nilai'] }}</td>
                    <td class="text-center {{ $row['persen_nilai'] >= 75 ? 'status-done' : '' }}">{{ $row['persen_nilai'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada data siswa pada kelas ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dicetak pada: {{ $dicetakPada }}</p>
</body>
</html>
