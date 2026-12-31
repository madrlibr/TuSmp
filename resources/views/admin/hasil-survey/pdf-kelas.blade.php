<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Survey per Kelas - {{ $periodeLabel }}</title>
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
            padding: 6px 8px;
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
        .badge-zero {
            color: #b91c1c;
            font-weight: bold;
        }
        .badge-ok {
            color: #047857;
            font-weight: bold;
        }
        .badge-mid {
            color: #1e40af;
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
        <p class="report-title">Laporan Hasil Survey per Kelas</p>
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
                <th style="width: 36px;">No</th>
                <th>Nama Kelas</th>
                <th style="width: 90px;">Total Siswa</th>
                <th style="width: 110px;">Siswa Mengerjakan</th>
                <th style="width: 130px;">% Pengerjaan (Keaktifan)</th>
                <th style="width: 120px;">Akumulasi Total Nilai</th>
                <th style="width: 110px;">% Nilai Tercapai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kelasRows as $row)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-left">{{ $row['kelas']->nama_kelas }}</td>
                    <td class="text-center">{{ $row['total_siswa'] }}</td>
                    <td class="text-center">{{ $row['siswa_mengerjakan'] }}</td>
                    <td class="text-center {{ $row['persen_pengerjaan'] === 0 ? 'badge-zero' : ($row['persen_pengerjaan'] >= 75 ? 'badge-ok' : 'badge-mid') }}">
                        {{ $row['persen_pengerjaan'] }}%
                    </td>
                    <td class="text-center">{{ $row['total_nilai'] }}</td>
                    <td class="text-center {{ $row['persen_nilai'] >= 75 ? 'badge-ok' : ($row['persen_nilai'] === 0 ? 'badge-zero' : 'badge-mid') }}">
                        {{ $row['persen_nilai'] }}%
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Belum ada data kelas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dicetak pada: {{ $dicetakPada }}</p>
</body>
</html>
