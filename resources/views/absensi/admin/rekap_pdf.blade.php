<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 32px 28px; }
        .kop { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .kop h1 { font-size: 15px; margin: 0 0 4px; text-transform: uppercase; letter-spacing: 1px; }
        .kop p { margin: 2px 0; font-size: 9px; }
        h2 { font-size: 12px; margin: 0 0 10px; text-align: center; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #94a3b8; padding: 5px 7px; text-align: left; }
        th { background: #e2e8f0; font-size: 9px; text-transform: uppercase; }
        .num { text-align: right; }
        .ringkasan td { border: none; padding: 3px 6px; }
        .ttd { margin-top: 28px; width: 45%; float: right; text-align: center; line-height: 1.6; }
        .clear { clear: both; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>{{ $sekolah['nama'] }}</h1>
        <p>{{ $sekolah['alamat'] }}</p>
        <p>NPSN: {{ $sekolah['npsn'] }}</p>
    </div>

    <h2>Rekap Absensi</h2>

    <table class="ringkasan">
        <tr>
            <td>Periode</td>
            <td>: {{ trim(($filters['tanggal_mulai'] ?? '').' s.d. '.($filters['tanggal_selesai'] ?? '')) ?: 'Semua tanggal' }}</td>
            <td>Tahun Ajaran</td>
            <td>: {{ $filters['tahun_ajaran_id'] ?? 'Semua' }}</td>
        </tr>
        <tr>
            <td>Semester</td>
            <td>: {{ ucfirst($filters['semester'] ?? 'Semua') }}</td>
            <td>Status</td>
            <td>: {{ ucfirst($filters['status'] ?? 'Semua') }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Rombel</th>
                @foreach ($rekap['statuses'] as $status)
                    <th class="num">{{ strtoupper(substr($status, 0, 1)) }}</th>
                @endforeach
                <th class="num">Total</th>
                <th class="num">Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rekap['perKelas'] as $item)
                <tr>
                    <td>{{ $item['nama'] }}</td>
                    @foreach ($rekap['statuses'] as $status)
                        <td class="num">{{ $item['counts'][$status] }}</td>
                    @endforeach
                    <td class="num">{{ $item['total'] }}</td>
                    <td class="num">{{ $item['persentase'] }}%</td>
                </tr>
            @endforeach
            <tr>
                <td><strong>Sekolah</strong></td>
                @foreach ($rekap['statuses'] as $status)
                    <td class="num"><strong>{{ $rekap['sekolah']['counts'][$status] }}</strong></td>
                @endforeach
                <td class="num"><strong>{{ $rekap['sekolah']['total'] }}</strong></td>
                <td class="num"><strong>{{ $rekap['sekolah']['persentase'] }}%</strong></td>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>NISN</th>
                <th>Nama</th>
                <th>Rombel</th>
                <th>Mode</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap['baris'] as $item)
                <tr>
                    <td>{{ $item->tanggal->translatedFormat('d F Y') }}</td>
                    <td>{{ $item->student?->nisn ?? '-' }}</td>
                    <td>{{ $item->student?->nama ?? $item->guru?->name ?? '-' }}</td>
                    <td>{{ $item->student?->kelas?->nama_kelas ?? '-' }}</td>
                    <td>{{ ucfirst($item->mode) }}</td>
                    <td>{{ ucfirst($item->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada data absensi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd">
        <p>Mengetahui,</p>
        <p>Kepala Sekolah</p>
        <br><br><br>
        <p><strong>{{ $kepalaSekolah }}</strong></p>
    </div>
    <div class="clear"></div>
</body>
</html>
